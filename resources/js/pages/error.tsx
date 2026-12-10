import { Head, Link } from '@inertiajs/react';
import { home } from '@/routes';
const messages: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Không có quyền truy cập',
        description: 'Bạn không có quyền truy cập trang này.',
    },
    404: {
        title: 'Không tìm thấy trang',
        description: 'Trang hoặc khách sạn bạn đang tìm không còn tồn tại.',
    },
    419: {
        title: 'Phiên làm việc đã hết hạn',
        description: 'Vui lòng tải lại trang rồi thử lại.',
    },
    429: {
        title: 'Quá nhiều yêu cầu',
        description: 'Vui lòng đợi một lát rồi thử lại.',
    },
    500: {
        title: 'Đã có lỗi xảy ra',
        description:
            'Chúng tôi chưa thể xử lý yêu cầu của bạn. Vui lòng thử lại sau ít phút.',
    },
};
export default function ErrorPage({ status }: { status: number }) {
    const message = messages[status] ?? messages[500];
    return (
        <main className="grid min-h-screen place-items-center bg-slate-950 px-5 py-16 text-white">
            <Head title={message.title}>
                <meta
                    head-key="robots"
                    name="robots"
                    content="noindex, nofollow"
                />
            </Head>
            <div className="grid max-w-lg gap-6 text-center">
                <p className="text-7xl font-semibold text-emerald-300">
                    {status}
                </p>
                <h1 className="text-3xl font-semibold">{message.title}</h1>
                <p className="leading-7 text-slate-300">
                    {message.description}
                </p>
                <Link
                    href={home()}
                    className="rounded-full bg-emerald-600 px-6 py-3 font-semibold text-white hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-300"
                >
                    Quay lại trang chủ
                </Link>
            </div>
        </main>
    );
}
