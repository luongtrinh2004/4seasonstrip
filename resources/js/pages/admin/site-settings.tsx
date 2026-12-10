import { Form, Head } from '@inertiajs/react';
import {
    edit,
    update,
} from '@/actions/App/Http/Controllers/Admin/SiteSettingController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

type SiteSettingsForm = {
    company_name: string;
    company_tagline: string | null;
    company_address: string | null;
    google_maps_url: string | null;
    company_phone: string | null;
    company_email: string | null;
    zalo_number: string | null;
    facebook_url: string | null;
    instagram_url: string | null;
    tiktok_url: string | null;
    youtube_url: string | null;
    hero_title: string;
    hero_subtitle: string | null;
    about_title: string;
    about_description: string;
    home_packages_title: string;
    home_packages_subtitle: string | null;
    home_testimonials_title: string;
    home_testimonials_subtitle: string | null;
    home_cta_title: string;
    home_cta_description: string | null;
    home_cta_button_text: string;
    seo_default_title: string;
    seo_default_description: string;
};

type Props = {
    settings: SiteSettingsForm;
};

export default function SiteSettings({ settings }: Props) {
    return (
        <>
            <Head title="Cấu hình website" />

            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Cấu hình website"
                    description="Quản lý thông tin doanh nghiệp, thông tin liên hệ, mạng xã hội và nội dung chính của trang chủ."
                />

                <Form<SiteSettingsForm>
                    {...update.form()}
                    options={{ preserveScroll: true }}
                    setDefaultsOnSuccess
                    className="grid gap-6"
                >
                    {({ errors, isDirty, processing, recentlySuccessful }) => (
                        <>
                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Thông tin doanh nghiệp
                                    </CardTitle>
                                    <CardDescription>
                                        Thông tin chính hiển thị cho khách hàng.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5 md:grid-cols-2">
                                    <Field
                                        id="company_name"
                                        label="Tên công ty"
                                        error={errors.company_name}
                                    >
                                        <Input
                                            id="company_name"
                                            name="company_name"
                                            defaultValue={settings.company_name}
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="company_tagline"
                                        label="Khẩu hiệu"
                                        error={errors.company_tagline}
                                    >
                                        <Input
                                            id="company_tagline"
                                            name="company_tagline"
                                            defaultValue={
                                                settings.company_tagline ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="company_email"
                                        label="Email"
                                        error={errors.company_email}
                                    >
                                        <Input
                                            id="company_email"
                                            name="company_email"
                                            type="email"
                                            defaultValue={
                                                settings.company_email ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="company_phone"
                                        label="Số điện thoại"
                                        error={errors.company_phone}
                                    >
                                        <Input
                                            id="company_phone"
                                            name="company_phone"
                                            type="tel"
                                            placeholder="0912345678"
                                            defaultValue={
                                                settings.company_phone ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="zalo_number"
                                        label="Số Zalo"
                                        error={errors.zalo_number}
                                    >
                                        <Input
                                            id="zalo_number"
                                            name="zalo_number"
                                            type="tel"
                                            placeholder="0909123456"
                                            defaultValue={
                                                settings.zalo_number ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="company_address"
                                        label="Địa chỉ"
                                        error={errors.company_address}
                                        className="md:col-span-2"
                                    >
                                        <Textarea
                                            id="company_address"
                                            name="company_address"
                                            defaultValue={
                                                settings.company_address ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="google_maps_url"
                                        label="Liên kết Google Maps"
                                        error={errors.google_maps_url}
                                        className="md:col-span-2"
                                    >
                                        <Input
                                            id="google_maps_url"
                                            name="google_maps_url"
                                            type="url"
                                            placeholder="https://maps.app.goo.gl/..."
                                            defaultValue={
                                                settings.google_maps_url ?? ''
                                            }
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>Giới thiệu công ty</CardTitle>
                                    <CardDescription>
                                        Đoạn giới thiệu ngắn hiển thị trên trang
                                        chủ.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5">
                                    <Field
                                        id="about_title"
                                        label="Tiêu đề giới thiệu"
                                        error={errors.about_title}
                                    >
                                        <Input
                                            id="about_title"
                                            name="about_title"
                                            defaultValue={settings.about_title}
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="about_description"
                                        label="Nội dung giới thiệu"
                                        error={errors.about_description}
                                    >
                                        <Textarea
                                            id="about_description"
                                            name="about_description"
                                            defaultValue={
                                                settings.about_description
                                            }
                                            rows={5}
                                            required
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Tiêu đề các khu vực trang chủ
                                    </CardTitle>
                                    <CardDescription>
                                        Thiết lập nội dung cho khu vực khách sạn
                                        nổi bật và đánh giá khách hàng.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5 md:grid-cols-2">
                                    <Field
                                        id="home_packages_title"
                                        label="Tiêu đề khách sạn nổi bật"
                                        error={errors.home_packages_title}
                                    >
                                        <Input
                                            id="home_packages_title"
                                            name="home_packages_title"
                                            defaultValue={
                                                settings.home_packages_title
                                            }
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="home_testimonials_title"
                                        label="Tiêu đề đánh giá khách hàng"
                                        error={errors.home_testimonials_title}
                                    >
                                        <Input
                                            id="home_testimonials_title"
                                            name="home_testimonials_title"
                                            defaultValue={
                                                settings.home_testimonials_title
                                            }
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="home_packages_subtitle"
                                        label="Mô tả khách sạn nổi bật"
                                        error={errors.home_packages_subtitle}
                                    >
                                        <Textarea
                                            id="home_packages_subtitle"
                                            name="home_packages_subtitle"
                                            defaultValue={
                                                settings.home_packages_subtitle ??
                                                ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="home_testimonials_subtitle"
                                        label="Mô tả đánh giá khách hàng"
                                        error={
                                            errors.home_testimonials_subtitle
                                        }
                                    >
                                        <Textarea
                                            id="home_testimonials_subtitle"
                                            name="home_testimonials_subtitle"
                                            defaultValue={
                                                settings.home_testimonials_subtitle ??
                                                ''
                                            }
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Lời kêu gọi hành động (CTA)
                                    </CardTitle>
                                    <CardDescription>
                                        Lời mời nhận tư vấn hiển thị phía trên
                                        chân trang.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5 md:grid-cols-2">
                                    <Field
                                        id="home_cta_title"
                                        label="Tiêu đề CTA"
                                        error={errors.home_cta_title}
                                    >
                                        <Input
                                            id="home_cta_title"
                                            name="home_cta_title"
                                            defaultValue={
                                                settings.home_cta_title
                                            }
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="home_cta_button_text"
                                        label="Chữ trên nút CTA"
                                        error={errors.home_cta_button_text}
                                    >
                                        <Input
                                            id="home_cta_button_text"
                                            name="home_cta_button_text"
                                            defaultValue={
                                                settings.home_cta_button_text
                                            }
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="home_cta_description"
                                        label="Mô tả CTA"
                                        error={errors.home_cta_description}
                                        className="md:col-span-2"
                                    >
                                        <Textarea
                                            id="home_cta_description"
                                            name="home_cta_description"
                                            defaultValue={
                                                settings.home_cta_description ??
                                                ''
                                            }
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>SEO mặc định</CardTitle>
                                    <CardDescription>
                                        Tiêu đề và mô tả hiển thị trên kết quả
                                        tìm kiếm cho trang chủ.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5">
                                    <Field
                                        id="seo_default_title"
                                        label="Tiêu đề SEO"
                                        error={errors.seo_default_title}
                                    >
                                        <Input
                                            id="seo_default_title"
                                            name="seo_default_title"
                                            defaultValue={
                                                settings.seo_default_title
                                            }
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="seo_default_description"
                                        label="Mô tả SEO (meta description)"
                                        error={errors.seo_default_description}
                                    >
                                        <Textarea
                                            id="seo_default_description"
                                            name="seo_default_description"
                                            defaultValue={
                                                settings.seo_default_description
                                            }
                                            required
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Nội dung banner đầu trang
                                    </CardTitle>
                                    <CardDescription>
                                        Tiêu đề và mô tả mở đầu trên trang chủ.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5">
                                    <Field
                                        id="hero_title"
                                        label="Tiêu đề chính"
                                        error={errors.hero_title}
                                    >
                                        <Input
                                            id="hero_title"
                                            name="hero_title"
                                            defaultValue={settings.hero_title}
                                            required
                                        />
                                    </Field>

                                    <Field
                                        id="hero_subtitle"
                                        label="Tiêu đề phụ"
                                        error={errors.hero_subtitle}
                                    >
                                        <Textarea
                                            id="hero_subtitle"
                                            name="hero_subtitle"
                                            defaultValue={
                                                settings.hero_subtitle ?? ''
                                            }
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <Card>
                                <CardHeader>
                                    <CardTitle>Mạng xã hội</CardTitle>
                                    <CardDescription>
                                        Nhập URL đầy đủ, bắt đầu bằng http://
                                        hoặc https://.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-5 md:grid-cols-2">
                                    <Field
                                        id="facebook_url"
                                        label="Facebook"
                                        error={errors.facebook_url}
                                    >
                                        <Input
                                            id="facebook_url"
                                            name="facebook_url"
                                            type="url"
                                            defaultValue={
                                                settings.facebook_url ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="instagram_url"
                                        label="Instagram"
                                        error={errors.instagram_url}
                                    >
                                        <Input
                                            id="instagram_url"
                                            name="instagram_url"
                                            type="url"
                                            defaultValue={
                                                settings.instagram_url ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="tiktok_url"
                                        label="TikTok"
                                        error={errors.tiktok_url}
                                    >
                                        <Input
                                            id="tiktok_url"
                                            name="tiktok_url"
                                            type="url"
                                            defaultValue={
                                                settings.tiktok_url ?? ''
                                            }
                                        />
                                    </Field>

                                    <Field
                                        id="youtube_url"
                                        label="YouTube"
                                        error={errors.youtube_url}
                                    >
                                        <Input
                                            id="youtube_url"
                                            name="youtube_url"
                                            type="url"
                                            defaultValue={
                                                settings.youtube_url ?? ''
                                            }
                                        />
                                    </Field>
                                </CardContent>
                            </Card>

                            <div className="flex items-center gap-4">
                                <Button disabled={processing || !isDirty}>
                                    {processing ? 'Đang lưu…' : 'Lưu thay đổi'}
                                </Button>
                                {recentlySuccessful && (
                                    <p className="text-muted-foreground text-sm">
                                        Đã lưu thay đổi.
                                    </p>
                                )}
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

function Field({
    id,
    label,
    error,
    className,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <div className={`grid gap-2 ${className ?? ''}`}>
            <Label htmlFor={id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

SiteSettings.layout = {
    breadcrumbs: [
        {
            title: 'Cấu hình website',
            href: edit(),
        },
    ],
};
