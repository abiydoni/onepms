<?php
namespace App\Controllers;

class HousekeepingController extends BaseController
{
    public function taskList()
    {
        return view('housekeeping/task_list', $this->viewData);
    }

    public function assignTask()
    {
        return view('housekeeping/assign_task', $this->viewData);
    }

    public function linenStock()
    {
        return view('housekeeping/linen_stock', $this->viewData);
    }

    public function linenLaundry()
    {
        return view('housekeeping/linen_laundry', $this->viewData);
    }

}
