import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    FilePlus2,
    MapPin,
    Pencil,
    ReceiptText,
    Phone,
    Users,
} from 'lucide-react';
import { updateStatus } from '@/actions/App/Http/Controllers/Admin/BookingController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatCurrency, formatDate, formatPhone } from '@/lib/format';
import { type BookingData } from '@/pages/admin/bookings/booking-form';
import { StatusBadge } from '@/pages/admin/bookings/index';
import { edit, index, show } from '@/routes/admin/bookings';
import {
    create as createInvoice,
    show as showInvoice,
} from '@/routes/admin/invoices';

const transitionLabels: Record<string, string> = {
    confirmed: 'Xác nhận booking',
    cancelled: 'Hủy booking',
    completed: 'Đánh dấu hoàn thành',
};

export default function ShowBooking({ booking }: { booking: BookingData }) {
    const { auth } = usePage().props;

    function changeStatus(status: string) {
        if (
            status === 'cancelled' &&
            !window.confirm(
                'Bạn có chắc muốn hủy booking này? Thao tác này không thể hoàn tác.',
            )
        ) {
            return;
        }
        router.patch(
            updateStatus.url(booking.id),
            { status },
            { preserveScroll: true },
        );
    }

    return (
        <>
            <Head title={`Booking #${booking.id}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <Heading
                        title={`Booking #${booking.id}`}
                        description={`${booking.customer.name} — ${booking.package.title}`}
                    />
                    <StatusBadge status={booking.status} />
                </div>

                <div className="grid gap-5 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Khách hàng</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            <p className="text-lg font-semibold">
                                {booking.customer.name}
                            </p>
                            <p className="flex items-center gap-2">
                                <Phone className="text-muted-foreground size-4" />
                                {formatPhone(booking.customer.phone)}
                            </p>
                            {booking.customer.email && (
                                <p>{booking.customer.email}</p>
                            )}
                            {booking.customer.address && (
                                <p className="flex items-start gap-2">
                                    <MapPin className="text-muted-foreground mt-0.5 size-4 shrink-0" />
                                    {booking.customer.address}
                                </p>
                            )}
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Chuyến đi</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            <p className="text-lg font-semibold">
                                {booking.package.title}
                            </p>
                            <p className="text-muted-foreground">
                                {booking.package.destination}
                            </p>
                            <p className="flex items-center gap-2">
                                <CalendarDays className="text-muted-foreground size-4" />
                                {formatDate(booking.departure_date)}
                            </p>
                            <p className="flex items-center gap-2">
                                <Users className="text-muted-foreground size-4" />
                                {booking.participant_count} khách
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Tổng hợp chi phí</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-2">
                        <div className="flex justify-between gap-4 text-sm">
                            <span className="text-muted-foreground">
                                Giá mỗi khách
                            </span>
                            <span>
                                {formatCurrency(Number(booking.package.price))}
                            </span>
                        </div>
                        <div className="flex justify-between gap-4 text-sm">
                            <span className="text-muted-foreground">
                                Số khách
                            </span>
                            <span>{booking.participant_count}</span>
                        </div>
                        <div className="flex justify-between gap-4 border-t pt-3 text-lg font-semibold">
                            <span>Tổng tiền</span>
                            <span>
                                {formatCurrency(Number(booking.total_price))}
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <div className="flex flex-wrap gap-3">
                    {auth.permissions.viewInvoices && booking.invoice && (
                        <Button asChild>
                            <Link href={showInvoice(booking.invoice.id)}>
                                <ReceiptText />
                                {booking.invoice.invoice_number}
                            </Link>
                        </Button>
                    )}
                    {auth.permissions.createInvoices &&
                        !booking.invoice &&
                        booking.status !== 'cancelled' && (
                            <Button asChild>
                                <Link
                                    href={createInvoice({
                                        query: { booking_id: booking.id },
                                    })}
                                >
                                    <FilePlus2 />
                                    Tạo hóa đơn
                                </Link>
                            </Button>
                        )}
                    {auth.permissions.editBookings &&
                        booking.status === 'pending' && (
                            <Button variant="outline" asChild>
                                <Link href={edit(booking.id)}>
                                    <Pencil />
                                    Sửa booking
                                </Link>
                            </Button>
                        )}
                    {auth.permissions.editBookings &&
                        booking.available_statuses.map((status) => (
                            <Button
                                key={status}
                                variant={
                                    status === 'cancelled'
                                        ? 'destructive'
                                        : 'default'
                                }
                                onClick={() => changeStatus(status)}
                            >
                                {transitionLabels[status] ?? status}
                            </Button>
                        ))}
                    <Button variant="outline" asChild>
                        <Link href={index()}>Quay lại</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

ShowBooking.layout = ({ booking }: { booking: BookingData }) => ({
    breadcrumbs: [
        { title: 'Booking', href: index() },
        { title: `#${booking.id}`, href: show(booking.id) },
    ],
});
