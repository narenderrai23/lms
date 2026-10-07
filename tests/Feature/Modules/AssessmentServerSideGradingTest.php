<?php

namespace Tests\Feature\Modules;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Assessment\Models\AssessmentAttempt;
use Modules\Assessment\Models\ModuleAssessment;
use Modules\Course\Models\Course;
use Modules\Course\Models\CourseEnrollment;
use Modules\Student\Models\Student;
use Tests\TestCase;

/**
 * The correct option must never reach the browser before the student answers,
 * and the grade must come only from answers checked + stored server-side.
 */
class AssessmentServerSideGradingTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;

    private ModuleAssessment $quiz;

    protected function setUp(): void
    {
        parent::setUp();

        config(['assessment.translation.driver' => 'null']);

        $this->student = Student::factory()->create()->fresh();
        $course = Course::factory()->create();

        CourseEnrollment::create([
            'student_id' => $this->student->id,
            'course_id'  => $course->id,
            'started_at' => now(),
            'status'     => 1,
        ]);

        $this->quiz = ModuleAssessment::create([
            'course_id'          => $course->id,
            'title'              => 'Assessment Test',
            'pass_percentage'    => 50,
            'time_limit_minutes' => 30,
            'shuffle_questions'  => false,
            'shuffle_options'    => false,
            'is_published'       => true,
        ]);

        foreach (['B', 'C'] as $i => $correct) {
            $this->quiz->questions()->create([
                'question'       => "Question {$i}",
                'option_a'       => 'Alpha',
                'option_b'       => 'Bravo',
                'option_c'       => 'Charlie',
                'option_d'       => 'Delta',
                'correct_option' => $correct,
                'explanation'    => "SECRET-EXPLANATION-{$i}",
                'position'       => $i + 1,
            ]);
        }
    }

    private function startAttempt(): AssessmentAttempt
    {
        $this->actingAs($this->student, 'student')
            ->post(route('student.quizzes.start', $this->quiz->id))
            ->assertOk()
            ->assertDontSee('SECRET-EXPLANATION', false)
            ->assertDontSee('"correct"', false);

        return AssessmentAttempt::where('student_id', $this->student->id)->latest('id')->firstOrFail();
    }

    public function test_answer_is_checked_on_server_and_locked(): void
    {
        $attempt = $this->startAttempt();
        [$q1, $q2] = $this->quiz->questions()->orderBy('position')->get();
        $url = route('student.quizzes.answer', [$this->quiz->id, $attempt->id]);

        $this->postJson($url, ['question_id' => $q1->id, 'option' => 'A'])
            ->assertOk()
            ->assertJson(['selected' => 'A', 'is_correct' => false, 'correct' => 'B']);

        // A resend with the now-known correct letter doesn't change the stored answer.
        $this->postJson($url, ['question_id' => $q1->id, 'option' => 'B'])
            ->assertOk()
            ->assertJson(['selected' => 'A', 'is_correct' => false]);

        $this->postJson($url, ['question_id' => $q2->id, 'option' => 'C'])
            ->assertOk()
            ->assertJson(['is_correct' => true]);

        // In-progress answers live in the session, not the database.
        $this->assertSame(0, $attempt->answers()->count());
        $this->assertSame([$q1->id => 'A', $q2->id => 'C'], session('assessment_answers.'.$attempt->id));

        // Forged answers in the submit form are ignored.
        $this->post(route('student.quizzes.submit', [$this->quiz->id, $attempt->id]), [
            'answers' => [$q1->id => 'B', $q2->id => 'C'],
        ])->assertRedirect(route('student.quizzes.result', [$this->quiz->id, $attempt->id]));

        // Written to the database once, on grading; session copy dropped.
        $this->assertSame(2, $attempt->answers()->count());
        $this->assertNull(session('assessment_answers.'.$attempt->id));

        $attempt->refresh();
        $this->assertSame(1, $attempt->score);
        $this->assertEquals(50.0, (float) $attempt->percentage);
        $this->assertNotNull($attempt->completed_at);
    }

    public function test_unanswered_questions_score_zero_even_if_posted(): void
    {
        $attempt = $this->startAttempt();
        $ids = $this->quiz->questions()->pluck('correct_option', 'id')->all();

        $this->post(route('student.quizzes.submit', [$this->quiz->id, $attempt->id]), ['answers' => $ids]);

        $attempt->refresh();
        $this->assertSame(0, $attempt->score);
        $this->assertSame(2, $attempt->answers()->whereNull('selected_option')->count());
    }

    public function test_cannot_answer_after_submit_or_foreign_question(): void
    {
        $attempt = $this->startAttempt();
        $url = route('student.quizzes.answer', [$this->quiz->id, $attempt->id]);

        $this->postJson($url, ['question_id' => 999999, 'option' => 'A'])->assertNotFound();

        $this->post(route('student.quizzes.submit', [$this->quiz->id, $attempt->id]));

        $this->postJson($url, ['question_id' => $this->quiz->questions()->value('id'), 'option' => 'A'])
            ->assertStatus(409);
    }

    public function test_resume_shows_already_answered_question_revealed(): void
    {
        $attempt = $this->startAttempt();
        $q1 = $this->quiz->questions()->orderBy('position')->first();

        $this->postJson(route('student.quizzes.answer', [$this->quiz->id, $attempt->id]), [
            'question_id' => $q1->id, 'option' => 'B',
        ])->assertOk();

        // Refresh: only the answered question's explanation is on the page.
        $this->get(route('student.quizzes.start', $this->quiz->id))
            ->assertOk()
            ->assertSee('SECRET-EXPLANATION-0', false)
            ->assertDontSee('SECRET-EXPLANATION-1', false);
    }
}
