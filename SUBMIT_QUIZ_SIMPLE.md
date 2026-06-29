# Submitting a Quiz — Simple Guide

This is a plain-language guide to how a quiz gets submitted. For the full technical
details, see [`SUBMIT_QUIZ.md`](SUBMIT_QUIZ.md).

## The big picture

A student goes through a few steps to take a quiz. Submitting is the step where their
answers are sent in and graded.

| Step | What the student does |
| --- | --- |
| 3 | Clicks **Start Assessment** — a random questions is picked and the timer begins |
| 4 | Answers the questions |
| **5** | **Sends in (submits) the quiz** |
| 6 | Sees their score and whether they passed |

## How the questions are chosen

Each quiz holds a pool of **50 questions**, but nobody answers all of them. When a
student clicks **Start Assessment**, the system picks **20 questions at random** from
the pool of 50 — this is their personal question *set* for the attempt.

A few things to know:

- The random 20 are chosen **once**, at the moment they start. The same set stays with
  them for the whole attempt — refreshing the page or going back and forth between
  questions won't shuffle in new ones.
- **Different people (and different attempts) usually get different questions.** Two
  students taking the same quiz will likely see different questions.
- Only the **20 questions in their set** count. The other 30 in the pool are simply not
  part of their attempt and don't affect their score.

## How a quiz gets sent in

The student only ever sees their own set of 20 questions. They show up one at a time.
There are three ways the quiz can be submitted:

1. **They click Submit.** They move through questions with *Previous* and *Next*. On the
   last question, the *Next* button becomes a green **Submit Quiz** button. Clicking it
   sends everything in.
2. **Time runs out (in the browser).** A timer counts down on screen. When it hits
   `00:00`, the quiz is sent in automatically.
3. **Time already ran out (on the server).** If they leave and come back after time is up,
   the system grades the quiz right away — even with no answers — and shows the result.

## What the answers look like

Each answer is just the question and the letter they chose (A, B, C, or D). If they skip a
question, that's fine — it's simply left blank.

## What happens after they submit

When the quiz is sent in, the system:

1. **Checks the answers** are valid (only A, B, C, or D allowed).
2. **Makes sure it's really their quiz** — not someone else's. If the quiz doesn't belong
   to them, they get an error and can't submit.
3. **Grades it once.** Even if the quiz tries to submit more than once (say, the timer and
   a click happen together), it's only graded a single time.
4. **Shows the result page** with their score.

## Keeping it safe

Each quiz is tied to the person taking it. Nobody can submit answers for someone else's
quiz by messing with the web address — the system will block it with an error.

## In short

1. Each quiz has a pool of **50 questions**; every student gets a **random 20** of
   them, picked when they start, and only those 20 are graded.
1. There's one quiz form, and submitting sends it in.
2. It gets submitted when they click **Submit Quiz**, when **time runs out**, or
   **automatically** if they come back after the deadline.
3. The system checks the answers, confirms the quiz is theirs, grades it once, and shows
   the result.
