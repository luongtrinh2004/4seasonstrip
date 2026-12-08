import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import CustomerForm, {
    type CustomerData,
} from '@/pages/admin/customers/customer-form';
import { edit, index } from '@/routes/admin/customers';

export default function EditCustomer({ customer }: { customer: CustomerData }) {
    return (
        <>
            <Head title={`Sửa ${customer.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Sửa khách hàng"
                    description="Cập nhật thông tin hoặc liên hệ của khách hàng."
                />
                <CustomerForm customer={customer} />
            </div>
        </>
    );
}

EditCustomer.layout = ({ customer }: { customer: CustomerData }) => ({
    breadcrumbs: [
        { title: 'Khách hàng', href: index() },
        { title: customer.name, href: edit(customer.id) },
    ],
});
