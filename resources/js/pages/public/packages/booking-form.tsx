import { useForm } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import { useRef, useState, type FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatCurrency } from '@/lib/format';
import { store } from '@/routes/packages/bookings';

export type PublicBookingOptions = {
    min_departure_date: string;
    max_participants: number;
    submission_token: string;
};

const contactFields = [
    {
        name: 'name',
        label: 'Họ và tên',
        type: 'text',
        required: true,
        maxLength: 255,
        autoComplete: 'name',
    },
    {
        name: 'phone',
        label: 'Số điện thoại / Zalo',
        type: 'tel',
        required: true,
        maxLength: 30,
        autoComplete: 'tel',
    },
    {
        name: 'email',
        label: 'Email',
        type: 'email',
        required: true,
        maxLength: 255,
        autoComplete: 'email',
    },
] as const;

export default function PublicBookingForm({
    slug,
    price,
    options,
}: {
    slug: string;
    price: string;
    options: PublicBookingOptions;
}) {
    const form = useForm({
        name: '',
        phone: '',
        email: '',
        address: '',
        departure_date: '',
        participant_count: '1',
        submission_token: options.submission_token,
    });
    const departureDateInput = useRef<HTMLInputElement>(null);
    const [failure, setFailure] = useState('');
    const [success, setSuccess] = useState(false);
    const participantCount = Number(form.data.participant_count);
    const validCount =
        Number.isInteger(participantCount) &&
        participantCount >= 1 &&
        participantCount <= options.max_participants;

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        setFailure('');
        setSuccess(false);
        form.post(store.url(slug), {
            preserveScroll: true,
            onSuccess: (page) => {
                form.reset();
                const nextOptions = page.props.booking as PublicBookingOptions;
                form.setData('submission_token', nextOptions.submission_token);
                setSuccess(true);
            },
            onError: () => {
                requestAnimationFrame(() =>
                    document
                        .querySelector<HTMLElement>(
                            '#public-booking [aria-invalid="true"]',
                        )
                        ?.focus(),
                );
            },
            onHttpException: (response) => {
                setFailure(
                    response.status === 429
                        ? 'Bạn đã gửi quá nhiều yêu cầu. Vui lòng đợi một lát rồi thử lại.'
                        : response.status === 419
                          ? 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang trước khi gửi lại.'
                          : response.status === 404
                            ? 'Khách sạn này hiện không còn mở bán. Vui lòng chọn khách sạn khác.'
                            : 'Chưa thể xác nhận yêu cầu của bạn. Vui lòng gửi lại hoặc liên hệ với chúng tôi.',
                );
                return false;
            },
            onNetworkError: () => {
                setFailure(
                    'Mất kết nối. Vui lòng kiểm tra Internet rồi gửi lại; cùng một yêu cầu sẽ không bị tạo hai lần.',
                );
                return false;
            },
        });
    }

    return (
        <section
            id="public-booking"
            aria-labelledby="booking-heading"
            className="grid scroll-mt-24 gap-6 rounded-[2rem] border border-slate-200 bg-white p-6 shadow-sm sm:p-9"
        >
            <div className="grid gap-2">
                <h2
                    id="booking-heading"
                    className="text-2xl font-semibold text-slate-950"
                >
                    Đặt phòng
                </h2>
                <p className="text-sm leading-6 text-slate-600">
                    Có thể nhận phòng ngay từ hôm nay. Yêu cầu đặt phòng sẽ được
                    chúng tôi xác nhận phòng trống trước khi chốt.
                </p>
            </div>
            {success && (
                <p
                    role="status"
                    className="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800"
                >
                    Đã nhận yêu cầu đặt phòng. Chúng tôi sẽ liên hệ với bạn để
                    xác nhận phòng và ngày nhận phòng.
                </p>
            )}
            <form onSubmit={submit} className="grid gap-5">
                {failure && (
                    <p
                        role="alert"
                        className="rounded-xl bg-red-50 p-4 text-sm text-red-700"
                    >
                        {failure}
                    </p>
                )}
                <InputError
                    role="alert"
                    message={form.errors.submission_token}
                />
                <fieldset
                    disabled={form.processing}
                    className="grid gap-5 disabled:opacity-70"
                >
                    <legend className="sr-only">Thông tin đặt phòng</legend>
                    {contactFields.map((field) => (
                        <div key={field.name} className="grid gap-2">
                            <Label htmlFor={`booking-${field.name}`}>
                                {field.label}
                            </Label>
                            <Input
                                id={`booking-${field.name}`}
                                name={field.name}
                                type={field.type}
                                required={field.required}
                                maxLength={field.maxLength}
                                autoComplete={field.autoComplete}
                                value={form.data[field.name]}
                                onChange={(event) =>
                                    form.setData(field.name, event.target.value)
                                }
                                aria-invalid={!!form.errors[field.name]}
                                aria-describedby={`booking-${field.name}-error`}
                            />
                            {field.name === 'phone' && (
                                <p className="text-xs text-slate-500">
                                    Nhập số điện thoại Việt Nam, có thể bắt đầu
                                    bằng +84. Ví dụ: 0912345678 hoặc
                                    +84912345678.
                                </p>
                            )}
                            <InputError
                                id={`booking-${field.name}-error`}
                                message={form.errors[field.name]}
                            />
                        </div>
                    ))}
                    <div className="grid gap-2">
                        <Label htmlFor="booking-address">
                            Địa chỉ (không bắt buộc)
                        </Label>
                        <textarea
                            id="booking-address"
                            name="address"
                            autoComplete="street-address"
                            maxLength={1000}
                            rows={3}
                            value={form.data.address}
                            onChange={(event) =>
                                form.setData('address', event.target.value)
                            }
                            aria-invalid={!!form.errors.address}
                            aria-describedby="booking-address-error"
                            className="w-full rounded-md border border-slate-300 bg-transparent px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-emerald-600"
                        />
                        <InputError
                            id="booking-address-error"
                            message={form.errors.address}
                        />
                    </div>
                    <div className="grid gap-5 sm:grid-cols-2">
                        <div className="grid gap-2">
                            <Label htmlFor="booking-date">
                                Ngày nhận phòng
                            </Label>
                            <div className="relative">
                                <Input
                                    ref={departureDateInput}
                                    id="booking-date"
                                    name="departure_date"
                                    type="date"
                                    required
                                    min={options.min_departure_date}
                                    value={form.data.departure_date}
                                    onChange={(event) =>
                                        form.setData(
                                            'departure_date',
                                            event.target.value,
                                        )
                                    }
                                    aria-invalid={!!form.errors.departure_date}
                                    aria-describedby="booking-date-error"
                                    className="pr-10 [&::-webkit-calendar-picker-indicator]:hidden"
                                />
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    className="absolute top-1/2 right-1 size-7 -translate-y-1/2 text-slate-500 hover:text-emerald-700"
                                    aria-label="Mở lịch chọn ngày nhận phòng"
                                    aria-controls="booking-date"
                                    onClick={() => {
                                        const input =
                                            departureDateInput.current;
                                        if (!input) {
                                            return;
                                        }
                                        try {
                                            input.showPicker();
                                        } catch {
                                            input.focus();
                                        }
                                    }}
                                >
                                    <CalendarDays
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </Button>
                            </div>
                            <InputError
                                id="booking-date-error"
                                message={form.errors.departure_date}
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="booking-participants">
                                Số đêm (1–{options.max_participants})
                            </Label>
                            <Input
                                id="booking-participants"
                                name="participant_count"
                                type="number"
                                required
                                min={1}
                                max={options.max_participants}
                                step={1}
                                value={form.data.participant_count}
                                onChange={(event) =>
                                    form.setData(
                                        'participant_count',
                                        event.target.value,
                                    )
                                }
                                aria-invalid={!!form.errors.participant_count}
                                aria-describedby="booking-participants-error"
                            />
                            <InputError
                                id="booking-participants-error"
                                message={form.errors.participant_count}
                            />
                        </div>
                    </div>
                    <p
                        aria-live="polite"
                        className="rounded-xl bg-slate-50 p-4 font-semibold text-slate-800"
                    >
                        Tổng tiền dự kiến:{' '}
                        {validCount
                            ? formatCurrency(Number(price) * participantCount)
                            : '—'}
                    </p>
                    <p className="text-xs leading-6 text-slate-500">
                        Thông tin liên hệ của bạn chỉ được dùng để xử lý yêu cầu
                        đặt phòng và liên lạc về kỳ nghỉ này. Phòng chỉ được giữ
                        sau khi chúng tôi xác nhận.
                    </p>
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="rounded-full bg-emerald-700 text-white hover:bg-emerald-800"
                    >
                        {form.processing ? 'Đang gửi…' : 'Đặt phòng'}
                    </Button>
                </fieldset>
            </form>
        </section>
    );
}
