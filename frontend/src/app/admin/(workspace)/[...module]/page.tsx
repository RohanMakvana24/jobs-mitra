import { TrendingWorkspace } from '@/features/admin/trending';
import { BlogEditor } from '@/features/admin/blog-editor';
import { ExamResourceWorkspace } from '@/features/admin/exam-resources';
import { VerificationWorkspace } from '@/features/admin/verification';
import { ExtractionWorkspace } from '@/features/admin/extraction';
import { OpenRouterSettings } from '@/features/admin/openrouter';
import { CrawlInspector } from '@/features/admin/crawl-inspector';
import { RecruitmentWorkspace } from '@/features/admin/recruitment-workspace';
import type { Metadata } from 'next';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { Suspense } from 'react';
import { ArrowLeft, CalendarClock, ShieldAlert } from 'lucide-react';
import {
  ActivityFeed,
  AutomationPanel,
  SourcesPanel,
  SystemHealth,
} from '@/components/admin/overview';
import type { Activity, DashboardData, HealthService } from '@/components/admin/dashboard-data';
import { adminGet, requireAdministrator } from '@/components/admin/server';
import { canView, matchPage } from '@/components/admin/navigation';
import { Badge, Card } from '@/components/ui';
import ManagementPage from '@/features/admin/management-page';
import { MasterPage } from '@/features/admin/registry/master-page';
import { SourcesPage } from '@/features/admin/registry/source-detail';
import { modules } from '@/features/admin/registry/master-config';
import { RegistryLink } from '@/features/admin/registry/ui';
import AdminLoading from '../loading';

export const metadata: Metadata = {
  title: 'JobsMitra Admin',
  robots: { index: false, follow: false },
};
type Params = Promise<{ module: string[] }>;

function validDetail(path: string, base: string) {
  if (/^\/admin\/users\/(students|administrators|roles)$/.test(base))
    return /^\d+$/.test(path.slice(base.length + 1));
  if (base.startsWith('/admin/master-data/') && Object.hasOwn(modules, base.split('/').at(-1)!)) {
    return /^(?:new|\d+(?:\/edit)?)$/.test(path.slice(base.length + 1));
  }
  if (
    [
      '/admin/automation/crawl-runs',
      '/admin/automation/verification',
      '/admin/automation/duplicates',
    ].includes(base)
  )
    return /^\d+$/.test(path.slice(base.length + 1));
  if (base === '/admin/automation/sources') {
    return /^(?:new|\d+(?:\/(?:edit|endpoints|parser|schedule|permissions|revisions|crawl-history|discoveries|errors|statistics))?)$/.test(
      path.slice(base.length + 1),
    );
  }
  return false;
}

const moved: Record<string, string> = {
  '/admin/automation/official-sources': '/admin/automation/sources/official',
  '/admin/automation/unofficial-sources': '/admin/automation/sources/unofficial',
  '/admin/master-data/reservation': '/admin/master-data/reservation-categories',
  '/admin/master-data/locations': '/admin/master-data/districts',
};

async function Module({ params }: { params: Params }) {
  const [{ user, permissions }, route] = await Promise.all([requireAdministrator(), params]);
  const path = '/admin/' + route.module.join('/');
  if (moved[path]) redirect(moved[path]);
  const entry = matchPage(path);
  if (!entry || (path !== entry.page.path && !validDetail(path, entry.page.path))) notFound();

  const { group, page } = entry;
  if (!canView(page, permissions, user.super_admin)) {
    return (
      <Card className="max-w-xl space-y-3">
        <ShieldAlert size={25} className="text-warning" aria-hidden="true" />
        <h1 className="text-2xl font-semibold tracking-tight">Access restricted</h1>
        <p className="text-sm text-text-secondary">
          Your administrative account does not have access to this area.
        </p>
        <Link
          href="/admin"
          className="inline-flex min-h-11 items-center gap-2 text-sm font-semibold hover:underline"
        >
          <ArrowLeft size={16} aria-hidden="true" />
          Back to Overview
        </Link>
      </Card>
    );
  }
  if (path === '/admin/settings/openrouter') return <OpenRouterSettings />;
  if (path === '/admin/automation/extraction')
    return (
      <ExtractionWorkspace
        canBrowseSources={permissions.includes('sources.view')}
        canVerify={permissions.includes('recruitments.verify')}
      />
    );
  if (route.module[0] === 'automation' && ['verification', 'duplicates'].includes(route.module[1]))
    return (
      <VerificationWorkspace
        key={path}
        id={route.module[2]}
        duplicates={route.module[1] === 'duplicates'}
        canCreate={
          permissions.includes('recruitments.create') && permissions.includes('recruitments.view')
        }
        canDraftUpdate={permissions.includes('recruitments.updates.manage')}
      />
    );
  if (route.module[0] === 'content' && !page.phase)
    return (
      <BlogEditor
        key={path}
        section={route.module[1]}
        canPublish={permissions.includes('content.publish')}
      />
    );
  if (route.module[0] === 'examinations')
    return (
      <ExamResourceWorkspace
        key={path}
        kind={route.module[1]}
        title={page.label}
        permissions={permissions}
      />
    );
  if (route.module[0] === 'master-data')
    return <MasterPage segments={route.module} permissions={permissions} />;
  if (route.module[1] === 'sources' && route.module[0] === 'automation')
    return <SourcesPage segments={route.module} permissions={permissions} />;
  if (path === '/admin/recruitments/trending' || path === '/admin/analytics/trending')
    return <TrendingWorkspace canConfigure={permissions.includes('admin.settings')} />;
  if (route.module[0] === 'recruitments' && !page.phase)
    return <RecruitmentWorkspace view={route.module[1]} permissions={permissions} />;
  if (
    route.module[0] === 'automation' &&
    ['crawl-runs', 'queue', 'failures'].includes(route.module[1])
  )
    return <CrawlInspector section={route.module[1]} id={route.module[2]} />;
  if (page.phase) {
    const Icon = group.icon;
    return (
      <div className="space-y-5">
        <h1 className="text-3xl font-semibold tracking-tight">{page.label}</h1>
        <Card className="max-w-2xl">
          <div className="flex flex-wrap items-start justify-between gap-4">
            <span className="flex size-12 items-center justify-center rounded-xl bg-surface-secondary text-primary">
              <Icon size={22} aria-hidden="true" />
            </span>
            <Badge tone="upcoming">Phase {String(page.phase).padStart(2, '0')}</Badge>
          </div>
          <h2 className="mt-5 text-xl font-semibold tracking-tight">
            Scheduled for a future phase
          </h2>
          <p className="mt-2 max-w-prose text-sm text-text-secondary">
            {page.description ??
              `${page.label} belongs to ${group.label.toLowerCase()} and will be available in Phase ${String(page.phase).padStart(2, '0')}.`}
          </p>
          <div className="mt-5 flex items-center gap-2 border-t border-border pt-4 text-sm text-text-muted">
            <CalendarClock size={16} aria-hidden="true" />
            Workflows are currently unavailable.
          </div>
        </Card>
      </div>
    );
  }
  if (path === '/admin/activity') {
    const records = await adminGet<Activity[]>('admin/dashboard/activity');
    return (
      <div className="space-y-5">
        <h1 className="text-3xl font-semibold tracking-tight">Activity Center</h1>
        <ActivityFeed records={records} audit={permissions.includes('admin.audit')} />
      </div>
    );
  }
  if (path === '/admin/system/health') {
    const services = await adminGet<HealthService[]>('admin/system/health');
    return (
      <SystemHealth
        services={[
          {
            name: 'Next.js',
            status: 'Healthy',
            checked_at: new Date().toISOString(),
            response_ms: null,
          },
          ...services,
        ]}
      />
    );
  }
  if (path === '/admin/automation') {
    const data = await adminGet<DashboardData>('admin/dashboard');
    return (
      <div className="space-y-5">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <h1 className="text-3xl font-semibold tracking-tight">Automation Overview</h1>
          {permissions.includes('sources.view') && (
            <RegistryLink href="/admin/automation/sources" secondary>
              Source Registry
            </RegistryLink>
          )}
        </div>
        <AutomationPanel stages={data.pipeline} />
        <SourcesPanel sources={data.sources} totals={data.source_totals} />
      </div>
    );
  }
  return <ManagementPage path={path} user={user} permissions={permissions} />;
}

export default function Page({ params }: { params: Params }) {
  return (
    <Suspense fallback={<AdminLoading />}>
      <Module params={params} />
    </Suspense>
  );
}
