<?php

namespace Modules\Assessment\Http\Controllers\Backend;

use App\Authorizable;
use App\Http\Controllers\Backend\BackendBaseController;

class AssessmentsController extends BackendBaseController
{
    use Authorizable;

    public function __construct()
    {
        // Page Title
        $this->module_title = 'Assessments';

        // module name
        $this->module_name = 'assessments';

        // directory path of the module
        $this->module_path = 'assessment::backend';

        // module icon
        $this->module_icon = 'fa-regular fa-sun';

        // module model name, path
        $this->module_model = "Modules\Assessment\Models\Assessment";
    }

}
