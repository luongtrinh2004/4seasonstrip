import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import CustomerForm from '@/pages/admin/customers/customer-form';
import { create, index } from '@/routes/admin/customers';

export default function CreateCustomer() {
    return (
        <>
            <Head title="Thêm khách hàng" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Thêm khách hàng"
                    description="Thêm thông tin khách hàng mới để tạo booking."
                />
                <CustomerForm />
            </div>
        </>
    );
}

CreateCustomer.layout = {
    breadcrumbs: [
        { title: 'Khách hàng', href: index() },
        { title: 'Thêm khách hàng', href: create() },
    ],
};
