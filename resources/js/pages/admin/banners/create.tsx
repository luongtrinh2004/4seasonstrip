import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import BannerForm from '@/pages/admin/banners/banner-form';
import { create, index } from '@/routes/admin/banners';

export default function CreateBanner() {
    return (
        <>
            <Head title="Thêm banner mới" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Thêm banner mới"
                    description="Thêm slide mới cho khu vực banner đầu trang chủ."
                />
                <BannerForm />
            </div>
        </>
    );
}

CreateBanner.layout = {
    breadcrumbs: [
        { title: 'Banner', href: index() },
        { title: 'Thêm banner mới', href: create() },
    ],
};
