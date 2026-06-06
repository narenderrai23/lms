<?php

namespace Modules\MailManager\Http\Controllers\Backend;

use App\Http\Controllers\Backend\BackendBaseController;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Modules\MailManager\Http\Requests\SendTemplateTestRequest;
use Modules\MailManager\Http\Requests\StoreEmailTemplateRequest;
use Modules\MailManager\Http\Requests\UpdateEmailTemplateRequest;
use Modules\MailManager\Models\EmailTemplate;
use Yajra\DataTables\DataTables;

class EmailTemplatesController extends BackendBaseController
{
    public function __construct()
    {
        $this->module_title = 'Email Templates';
        $this->module_name = 'email_templates';
        $this->module_path = 'mailmanager::backend';
        $this->module_icon = 'ti ti-mail';
        $this->module_model = EmailTemplate::class;
    }

    /**
     * Server-side datatable feed.
     */
    public function index_data(): JsonResponse
    {
        $data = EmailTemplate::select('email_templates.*');

        return DataTables::of($data)
            ->addColumn('status_label', fn ($r) => $r->status_label)
            ->addColumn('action', function ($row) {
                $module_name = $this->module_name;

                return view('backend.includes.action_column', compact('module_name'))->with('data', $row);
            })
            ->editColumn('name', fn ($r) => '<strong>'.e($r->name).'</strong>')
            ->editColumn('key', fn ($r) => '<code>'.e($r->key).'</code>')
            ->editColumn('updated_at', function ($row) {
                $diff = Carbon::now()->diffInHours($row->updated_at);

                return $diff < 25
                    ? $row->updated_at->diffForHumans()
                    : $row->updated_at->isoFormat('llll');
            })
            ->rawColumns(['name', 'key', 'status_label', 'action'])
            ->make(true);
    }

    public function store(Request $request): RedirectResponse
    {
        // The base controller's store() is typed store(Request $request), so we
        // resolve the FormRequest from the container, which validates.
        app(StoreEmailTemplateRequest::class);

        extract($this->moduleContext());

        $module_action = 'Store';

        $data = $request->except(['_token', '_method']);

        $record = DB::transaction(fn () => EmailTemplate::create($data));

        flash("New '".Str::singular($module_title)."' Added")->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$record->id}");

        return redirect()->route("backend.{$module_name}.show", $record->id);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        app(UpdateEmailTemplateRequest::class);

        extract($this->moduleContext());

        $module_action = 'Update';

        $data = $request->except(['_token', '_method']);

        $record = DB::transaction(function () use ($data, $id) {
            $template = EmailTemplate::findOrFail($id);
            $template->update($data);

            return $template;
        });

        flash(Str::singular($module_title).' Updated Successfully')->success()->important();

        logUserAccess("{$module_title} {$module_action} | Id: {$record->id}");

        return redirect()->route("backend.{$module_name}.show", $record->id);
    }

    /**
     * Send a preview of the template (rendered with sample data) to an address.
     */
    public function test(SendTemplateTestRequest $request, $id): RedirectResponse
    {
        $template = EmailTemplate::findOrFail($id);
        $rendered = $template->render($this->sampleData());

        try {
            Mail::html($rendered['body'], function ($message) use ($request, $rendered) {
                $message->to($request->input('test_email'))->subject($rendered['subject']);
            });

            flash('Test email sent to '.$request->input('test_email').'.')->success()->important();
        } catch (\Throwable $e) {
            flash('Could not send test email: '.$e->getMessage())->error()->important();
        }

        return back();
    }

    /**
     * Sample placeholder values used when previewing/testing a template.
     *
     * @return array<string, string>
     */
    public function sampleData(): array
    {
        return [
            'name'      => 'John Doe',
            'email'     => 'john@example.com',
            'app_name'  => config('app.name'),
            'reset_url' => url('/password/reset/sample-token'),
        ];
    }
}
