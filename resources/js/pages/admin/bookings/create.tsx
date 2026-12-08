import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import BookingForm, {
    type CustomerOption,
    type PackageOption,
} from '@/pages/admin/bookings/booking-form';
import { create, index } from '@/routes/admin/bookings';

export default function CreateBooking({
    customers,
    packages,
}: {
    customers: CustomerOption[];
    packages: PackageOption[];
}) {
    return (
        <>
            <Head title="Tạo booking" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Tạo booking"
                    description="Ghi nhận booking mới, tổng tiền được tính tự động."
                />
                <BookingForm customers={customers} packages={packages} />
            </div>
        </>
    );
}

CreateBooking.layout = {
    breadcrumbs: [
        { title: 'Booking', href: index() },
        { title: 'Tạo booking', href: create() },
    ],
};
