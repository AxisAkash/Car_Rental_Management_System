<?php

final class BookingServiceTest extends DatabaseTestCase
{
    public function testCreatesAPendingOrderWithTheRightTotalAndHistory(): void
    {
        $carId = $this->addCar(4500);
        $orderId = (new BookingService())->create(1, $carId, self::day(2), self::day(5));

        $order = (new Order())->find($orderId);
        $this->assertSame('pending', $order['status']);
        $this->assertEquals(13500, $order['total_cost']);
        $this->assertSame(1, $this->rows('order_status_history', "order_id = {$orderId} AND to_status = 'pending'"));
    }

    public function testRejectsOverlappingDates(): void
    {
        $carId = $this->addCar();
        $this->addOrder($carId, self::day(10), self::day(15));

        $this->expectException(DomainException::class);
        (new BookingService())->create(1, $carId, self::day(12), self::day(18));
    }

    public function testRejectsABookingInsideAnother(): void
    {
        $carId = $this->addCar();
        $this->addOrder($carId, self::day(10), self::day(20), 'pending');
        try {
            (new BookingService())->create(1, $carId, self::day(12), self::day(13));
            $this->fail('Expected the overlap to be rejected');
        } catch (DomainException) {
            $this->assertSame(1, $this->rows('orders'), 'No second order may be written');
        }
    }

    public function testBackToBackBookingsAreAllowed(): void
    {
        // The return day of one booking can be the pick-up day of the next.
        $carId = $this->addCar();
        $this->addOrder($carId, self::day(10), self::day(15));
        $service = new BookingService();

        $service->create(1, $carId, self::day(15), self::day(17));
        $service->create(1, $carId, self::day(7), self::day(10));
        $this->assertSame(3, $this->rows('orders'));
    }

    public function testCancelledOrdersDoNotBlockDates(): void
    {
        $carId = $this->addCar();
        $this->addOrder($carId, self::day(10), self::day(15), 'cancelled');

        (new BookingService())->create(1, $carId, self::day(11), self::day(12));
        $this->assertSame(2, $this->rows('orders'));
    }

    public function testOtherCarsDoNotBlockDates(): void
    {
        $first = $this->addCar();
        $second = $this->addCar(name: 'Toyota Noah');
        $this->addOrder($first, self::day(10), self::day(15));

        $this->assertTrue((new BookingService())->isAvailable($second, self::day(10), self::day(15)));
        $this->assertFalse((new BookingService())->isAvailable($first, self::day(14), self::day(16)));
    }

    public function testUnavailableCarsCannotBeBooked(): void
    {
        $carId = $this->addCar(status: 'unavailable');
        $this->expectException(DomainException::class);
        (new BookingService())->create(1, $carId, self::day(2), self::day(3));
    }

    public function testBookedRangesSkipCancelledAndPastOrders(): void
    {
        $carId = $this->addCar();
        $this->addOrder($carId, self::day(-10), self::day(-5));
        $this->addOrder($carId, self::day(3), self::day(6), 'cancelled');
        $this->addOrder($carId, self::day(8), self::day(9), 'pending');

        $this->assertSame([['start' => self::day(8), 'end' => self::day(9)]], (new Order())->bookedRanges($carId));
    }

    public function testFleetSearchCanFilterByFreeDates(): void
    {
        $booked = $this->addCar(name: 'Booked car');
        $this->addCar(name: 'Free car');
        $this->addOrder($booked, self::day(5), self::day(8));

        $cars = (new Car())->search(['start' => self::day(6), 'end' => self::day(7)], 'name', 10, 0);
        $this->assertSame(['Free car'], array_column($cars, 'name'));
    }

    public function testSearchTreatsPercentAndUnderscoreLiterally(): void
    {
        $this->addCar(name: 'Toyota Axio');
        $this->addCar(name: 'Promo 100% off');

        $this->assertCount(0, (new Car())->search(['q' => '_'], 'name', 10, 0), '"_" must not match any character');
        $this->assertSame(['Promo 100% off'], array_column((new Car())->search(['q' => '100%'], 'name', 10, 0), 'name'));
    }
}
