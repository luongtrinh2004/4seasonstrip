import { Head } from '@inertiajs/react';
import AppearanceTabs from '@/components/appearance-tabs';
import Heading from '@/components/heading';
import { edit as editAppearance } from '@/routes/appearance';

export default function Appearance() {
    return (
        <>
            <Head title="Cài đặt giao diện" />

            <h1 className="sr-only">Cài đặt giao diện</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Cài đặt giao diện"
                    description="Chọn giao diện Sáng, Tối hoặc Theo hệ thống cho tài khoản của bạn"
                />
                <AppearanceTabs />
            </div>
        </>
    );
}

Appearance.layout = {
    breadcrumbs: [
        {
            title: 'Cài đặt giao diện',
            href: editAppearance(),
        },
    ],
};
