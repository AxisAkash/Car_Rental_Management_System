<?php
class HomeController extends Controller
{
    public function index(): void
    {
        $carModel = new Car();
        $this->view('home/index', [
            'title' => 'Car rental in Dhaka',
            'metaDescription' => 'Rent a sedan, SUV, microbus or pick-up in Dhaka. See real availability, get an instant invoice and pay by bKash, Nagad, card or cash.',
            'pageType' => 'marketing',
            'featuredCars' => $carModel->featured(3),
            'typeCounts' => $carModel->typeCounts(),
        ]);
    }
}
