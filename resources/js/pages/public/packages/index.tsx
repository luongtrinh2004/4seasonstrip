import SeoHead from '@/components/public/seo-head';
import { Link } from '@inertiajs/react';
import { Compass, MessageCircle, Sparkles } from 'lucide-react';
import PackageCard from '@/components/public/package-card';
import PublicPagination from '@/components/public/public-pagination';
import { getPackageGridItemClassName } from '@/pages/public/package-grid-layout';
import { home } from '@/routes';
import type {
    PaginatedData,
    PublicPackage,
    PublicSite,
    SeoMeta,
} from '@/types';

type Props = {
    site: PublicSite;
    seo: SeoMeta;
    packages: PaginatedData<PublicPackage>;
};

export default function PackageIndex({ site, seo, packages }: Props) {
    return (
        <>
            <SeoHead seo={seo} />

            <section className="relative isolate overflow-hidden bg-slate-950 px-5 py-16 text-white sm:px-8 sm:py-20 lg:px-10">
                <div className="absolute inset-0 -z-10 bg-[radial-gradient(circle_at_top_left,rgba(16,185,129,0.28),transparent_40%),radial-gradient(circle_at_bottom_right,rgba(14,165,233,0.2),transparent_35%)]" />
                <div className="absolute -top-28 right-[12%] -z-10 size-72 rounded-full border-[48px] border-white/5" />

                <div className="mx-auto grid max-w-7xl gap-8">
                    <nav
                        aria-label="Đường dẫn"
                        className="flex items-center gap-2 text-sm text-slate-300"
                    >
                        <Link
                            href={home()}
                            prefetch
                            className="rounded transition hover:text-emerald-300 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-400"
                        >
                            Trang chủ
                        </Link>
                        <span aria-hidden="true">/</span>
                        <span aria-current="page" className="text-white">
                            Khách sạn
                        </span>
                    </nav>

                    <div className="grid max-w-3xl gap-5">
                        <div className="flex w-fit items-center gap-2 rounded-full border border-emerald-300/20 bg-emerald-400/10 px-4 py-2 text-xs font-semibold tracking-[0.16em] text-emerald-200 uppercase">
                            <Sparkles className="size-3.5" aria-hidden="true" />
                            Hành trình chọn lọc
                        </div>
                        <h1 className="text-4xl leading-tight font-semibold tracking-tight text-balance sm:text-5xl lg:text-6xl">
                            Tìm khách sạn phù hợp với bạn
                        </h1>
                        <p className="max-w-2xl text-base leading-7 text-slate-300 sm:text-lg sm:leading-8">
                            Khám phá những khách sạn chọn lọc với dịch vụ được
                            chuẩn bị chu đáo cho kỳ nghỉ thoải mái và đáng nhớ
                            cùng {site.company_name}.
                        </p>
                    </div>
                </div>
            </section>

            <section className="bg-slate-50 px-5 py-16 sm:px-8 sm:py-20 lg:px-10 lg:py-24">
                <div className="mx-auto grid max-w-7xl gap-10">
                    {packages.data.length > 0 ? (
                        <>
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                                <div className="grid gap-2">
                                    <p className="text-sm font-semibold tracking-[0.16em] text-emerald-700 uppercase">
                                        Danh sách khách sạn
                                    </p>
                                    <h2 className="text-2xl font-semibold tracking-tight text-slate-950 sm:text-3xl">
                                        Lên kế hoạch cho chuyến đi tiếp theo
                                    </h2>
                                </div>
                                <p className="text-sm text-slate-500">
                                    Hiển thị {packages.from}–{packages.to} trên
                                    tổng số {packages.total} khách sạn
                                </p>
                            </div>

                            <div className="grid gap-7 sm:grid-cols-2 lg:grid-cols-6">
                                {packages.data.map((travelPackage, index) => (
                                    <div
                                        key={travelPackage.id}
                                        className={getPackageGridItemClassName(
                                            index,
                                            packages.data.length,
                                        )}
                                    >
                                        <PackageCard
                                            travelPackage={travelPackage}
                                            zaloUrl={site.zalo_url}
                                        />
                                    </div>
                                ))}
                            </div>

                            <PublicPagination links={packages.links} />
                        </>
                    ) : (
                        <EmptyState zaloUrl={site.zalo_url} />
                    )}
                </div>
            </section>
        </>
    );
}

function EmptyState({ zaloUrl }: { zaloUrl: string | null }) {
    return (
        <div className="mx-auto grid max-w-xl justify-items-center gap-6 rounded-[2rem] border border-slate-200 bg-white px-6 py-14 text-center shadow-sm sm:px-12 sm:py-16">
            <span className="flex size-16 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700">
                <Compass className="size-8" aria-hidden="true" />
            </span>
            <div className="grid gap-3">
                <h2 className="text-2xl font-semibold tracking-tight text-slate-950">
                    Các khách sạn đang được chuẩn bị
                </h2>
                <p className="leading-7 text-slate-600">
                    Hiện chưa có khách sạn nào. Hãy liên hệ với chúng tôi để
                    được tư vấn hành trình theo mong muốn của bạn.
                </p>
            </div>
            {zaloUrl && (
                <a
                    href={zaloUrl}
                    target="_blank"
                    rel="noreferrer"
                    className="inline-flex items-center gap-2 rounded-full bg-emerald-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-emerald-600"
                >
                    <MessageCircle className="size-4" aria-hidden="true" />
                    Nhận tư vấn
                </a>
            )}
        </div>
    );
}
