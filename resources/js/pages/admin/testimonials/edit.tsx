import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import TestimonialForm, {
    type TestimonialData,
} from '@/pages/admin/testimonials/testimonial-form';
import { edit, index } from '@/routes/admin/testimonials';

export default function EditTestimonial({
    testimonial,
}: {
    testimonial: TestimonialData;
}) {
    return (
        <>
            <Head title={`Sửa đánh giá: ${testimonial.name}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Sửa đánh giá"
                    description="Cập nhật nội dung, số sao, ảnh hoặc trạng thái hiển thị của đánh giá."
                />
                <TestimonialForm testimonial={testimonial} />
            </div>
        </>
    );
}

EditTestimonial.layout = ({
    testimonial,
}: {
    testimonial: TestimonialData;
}) => ({
    breadcrumbs: [
        { title: 'Đánh giá khách hàng', href: index() },
        { title: testimonial.name, href: edit(testimonial.id) },
    ],
});
