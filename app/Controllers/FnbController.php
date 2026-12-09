<?php
namespace App\Controllers;

class FnbController extends BaseController
{
    public function posOrder()
    {
        return view('fnb/pos_order', $this->viewData);
    }

    public function posTable()
    {
        return view('fnb/pos_table', $this->viewData);
    }

    public function posHistory()
    {
        return view('fnb/pos_history', $this->viewData);
    }

    public function menuList()
    {
        return view('fnb/menu_list', $this->viewData);
    }

    public function menuCategory()
    {
        return view('fnb/menu_category', $this->viewData);
    }

    public function kitchenDisplay()
    {
        return view('fnb/kitchen_display', $this->viewData);
    }

    public function kitchenQueue()
    {
        return view('fnb/kitchen_queue', $this->viewData);
    }

}
