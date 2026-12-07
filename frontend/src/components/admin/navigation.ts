import {
  Bell,
  BriefcaseBusiness,
  CalendarDays,
  Database,
  FileText,
  Gauge,
  LayoutDashboard,
  Settings,
  Users,
  Workflow,
  type LucideIcon,
} from 'lucide-react';

export type AdminPage = {
  path: string;
  label: string;
  phase?: number;
  permission?: string | string[];
  requiresSuperAdmin?: boolean;
  description?: string;
};

type AdminGroup = { label: string; icon: LucideIcon; pages: AdminPage[] };
function future(base: string, entries: [string, string, number][]): AdminPage[] {
  return entries.map(([slug, label, phase]) => ({ path: `${base}/${slug}`, label, phase }));
}

export const groups: AdminGroup[] = [
  {
    label: 'Workspace',
    icon: LayoutDashboard,
    pages: [
      { path: '/admin', label: 'Overview' },
      { path: '/admin/activity', label: 'Activity Center' },
    ],
  },
  {
    label: 'Recruitment Management',
    icon: BriefcaseBusiness,
    pages: [
      ...[
        ['all', 'All Recruitments'],
        ['latest', 'Latest Jobs'],
        ['upcoming', 'Upcoming Jobs'],
        ['updates', 'Recruitment Updates'],
        ['dates', 'Important Dates'],
        ['archive', 'Historical Archive'],
      ].map(([slug, label]) => ({
        path: '/admin/recruitments/' + slug,
        label,
        permission: 'recruitments.view',
      })),
      {
        path: '/admin/recruitments/trending',
        label: 'Trending Jobs',
        permission: 'recruitments.view',
      },
    ],
  },
  {
    label: 'Examination Management',
    icon: CalendarDays,
    pages: [
      ['calendar', 'Exam Calendar'],
      ['stages', 'Examination Stages'],
      ['call-letters', 'Call Letters'],
      ['syllabus', 'Syllabus'],
      ['papers', 'Previous Question Papers'],
      ['answer-keys', 'Answer Keys'],
      ['results', 'Results'],
      ['merit-lists', 'Merit Lists'],
      ['cut-offs', 'Cut-off Marks'],
      ['study-materials', 'Study Materials'],
    ].map(([slug, label]) => ({
      path: '/admin/examinations/' + slug,
      label,
      permission: 'recruitments.view',
    })),
  },
  {
    label: 'Automation Center',
    icon: Workflow,
    pages: [
      { path: '/admin/automation', label: 'Automation Overview' },
      { path: '/admin/automation/sources', label: 'Source Registry', permission: 'sources.view' },
      {
        path: '/admin/automation/sources/official',
        label: 'Official Sources',
        permission: 'sources.view',
      },
      {
        path: '/admin/automation/sources/unofficial',
        label: 'Unofficial Sources',
        permission: 'sources.view',
      },
      { path: '/admin/automation/crawl-runs', label: 'Crawl Runs', permission: 'sources.view' },
      { path: '/admin/automation/queue', label: 'Processing Queue', permission: 'sources.view' },
      { path: '/admin/automation/failures', label: 'Failed Tasks', permission: 'sources.view' },
      {
        path: '/admin/automation/extraction',
        label: 'AI Extraction',
        permission: ['recruitments.update', 'admin.settings'],
      },
      {
        path: '/admin/automation/verification',
        label: 'Data Verification',
        permission: 'recruitments.verify',
      },
      {
        path: '/admin/automation/duplicates',
        label: 'Duplicate Detection',
        permission: 'recruitments.verify',
      },
      ...future('/admin/automation', [
        ['scheduler', 'Crawl Scheduler', 8],
        ['backfill', 'Historical Backfill', 11],
        ['publishing', 'Publishing Queue', 11],
      ]),
    ],
  },
  {
    label: 'Master Data',
    icon: Database,
    pages: [
      ['', 'Master Data Overview'],
      ['/departments', 'Departments'],
      ['/organizations', 'Organizations'],
      ['/job-categories', 'Job Categories'],
      ['/qualifications', 'Qualifications'],
      ['/specializations', 'Specializations'],
      ['/qualification-aliases', 'Qualification Aliases'],
      ['/reservation-categories', 'Reservation Categories'],
      ['/states', 'States'],
      ['/districts', 'Districts'],
      ['/employment-types', 'Employment Types'],
      ['/examination-types', 'Examination Types'],
    ].map(([slug, label]) => ({
      path: '/admin/master-data' + slug,
      label,
      permission: 'master-data.view',
    })),
  },
  {
    label: 'User Management',
    icon: Users,
    pages: [
      { path: '/admin/users/students', label: 'All Students', permission: 'admin.students' },
      {
        path: '/admin/users/administrators',
        label: 'Administrators',
        permission: 'admin.administrators',
      },
      { path: '/admin/users/roles', label: 'Roles', permission: 'admin.roles' },
      { path: '/admin/users/permissions', label: 'Permissions', permission: 'admin.roles' },
      ...future('/admin/users', [['analytics', 'Student Analytics', 15]]),
    ],
  },
  {
    label: 'Content Management',
    icon: FileText,
    pages: [
      { path: '/admin/content/blogs', label: 'Blogs', permission: 'content.edit' },
      { path: '/admin/content/categories', label: 'Blog Categories', permission: 'content.edit' },
      { path: '/admin/content/tags', label: 'Tags', permission: 'content.edit' },
      ...future('/admin/content', [['media', 'Media Library', 13]]),
    ],
  },
  {
    label: 'Notifications',
    icon: Bell,
    pages: future('/admin/notifications', [
      ['overview', 'Notification Overview', 16],
      ['templates', 'Notification Templates', 16],
      ['deliveries', 'Delivery History', 16],
      ['reminders', 'Scheduled Reminders', 16],
    ]),
  },
  {
    label: 'Analytics',
    icon: Gauge,
    pages: [
      {
        path: '/admin/analytics/trending',
        label: 'Trending Analytics',
        permission: 'recruitments.view',
      },
      ...future('/admin/analytics', [
        ['website', 'Website Analytics', 17],
        ['recruitment', 'Recruitment Analytics', 14],
        ['sources', 'Source Performance', 14],
      ]),
    ],
  },
  {
    label: 'System',
    icon: Settings,
    pages: [
      { path: '/admin/settings/general', label: 'General Settings', permission: 'admin.settings' },
      { path: '/admin/settings/seo', label: 'SEO Settings', permission: 'admin.settings' },
      { path: '/admin/settings/features', label: 'Feature Flags', permission: 'admin.settings' },
      {
        path: '/admin/settings/openrouter',
        label: 'OpenRouter Keys',
        permission: 'admin.settings',
        requiresSuperAdmin: true,
      },
      { path: '/admin/system/health', label: 'System Health' },
      { path: '/admin/system/audit-logs', label: 'Audit Logs', permission: 'admin.audit' },
      { path: '/admin/security', label: 'Security Settings' },
      { path: '/admin/account', label: 'My Account' },
    ],
  },
];

export function matchPage(path: string) {
  return groups
    .flatMap((group) => group.pages.map((page) => ({ group, page })))
    .filter(
      ({ page }) =>
        path === page.path || (page.path !== '/admin' && path.startsWith(page.path + '/')),
    )
    .sort((a, b) => b.page.path.length - a.page.path.length)[0];
}

export function canView(page: AdminPage, permissions: string[], superAdmin = false) {
  if (page.requiresSuperAdmin && !superAdmin) return false;
  if (!page.permission) return true;

  const allowed = Array.isArray(page.permission) ? page.permission : [page.permission];
  return allowed.some((permission) => permissions.includes(permission));
}
