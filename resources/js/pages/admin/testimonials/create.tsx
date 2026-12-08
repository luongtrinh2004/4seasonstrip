import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import TestimonialForm from '@/pages/admin/testimonials/testimonial-form';
import { create, index } from '@/routes/admin/testimonials';

export default function CreateTestimonial() {
    return (
        <>
            <Head title="Thêm đánh giá mới" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Thêm đánh giá mới"
                    description="Thêm đánh giá mới của khách hàng để hiển thị trên website."
                />
                <TestimonialForm />
            </div>
        </>
    );
}

CreateTestimonial.layout = {
    breadcrumbs: [
        { title: 'Đánh giá khách hàng', href: index() },
        { title: 'Thêm đánh giá mới', href: create() },
    ],
};
