import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PackageForm from '@/pages/admin/packages/package-form';
import { create, index } from '@/routes/admin/packages';

export default function CreatePackage() {
    return (
        <>
            <Head title="Thêm khách sạn mới" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Thêm khách sạn mới"
                    description="Thêm khách sạn mới kèm ảnh đại diện và album ảnh."
                />
                <PackageForm />
            </div>
        </>
    );
}

CreatePackage.layout = {
    breadcrumbs: [
        { title: 'Quản lý khách sạn', href: index() },
        { title: 'Thêm khách sạn mới', href: create() },
    ],
};
