import { Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import PackageForm, {
    type PackageData,
} from '@/pages/admin/packages/package-form';
import { edit, index } from '@/routes/admin/packages';

export default function EditPackage({
    package: packageData,
}: {
    package: PackageData;
}) {
    return (
        <>
            <Head title={`Sửa tour: ${packageData.title}`} />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Sửa tour"
                    description="Cập nhật thông tin, trạng thái, ảnh đại diện hoặc album ảnh của tour."
                />
                <PackageForm packageData={packageData} />
            </div>
        </>
    );
}

EditPackage.layout = ({ package: packageData }: { package: PackageData }) => ({
    breadcrumbs: [
        { title: 'Quản lý tour', href: index() },
        { title: packageData.title, href: edit(packageData.id) },
    ],
});
