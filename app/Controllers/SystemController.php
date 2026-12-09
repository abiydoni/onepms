<?php
namespace App\Controllers;

class SystemController extends BaseController
{
    public function typeList()
    {
        return view('setup/type_list', $this->viewData);
    }

    public function bedType()
    {
        return view('setup/bed_type', $this->viewData);
    }

    public function features()
    {
        return view('setup/features', $this->viewData);
    }

    public function roomRate()
    {
        return view('setup/room_rate', $this->viewData);
    }

    public function extraCharge()
    {
        return view('setup/extra_charge', $this->viewData);
    }

}
