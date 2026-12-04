'use client';

import { useState, type SubmitEvent } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input } from '@/components/ui';
import { humanLabel } from './records';
import { LoadState, PageIntro } from './management-ui';
import { adminRequest, useAdminData } from './requests';

type FeatureFlag = { key: string; enabled: boolean; description?: string };
type SettingsData = {
  general: Record<string, string | null>;
  seo: Record<string, string | null>;
  features: FeatureFlag[];
};

type SettingField = {
  name: string;
  label: string;
  maxLength: number;
  type?: string;
  required?: boolean;
};

const fields: Record<'general' | 'seo', SettingField[]> = {
  general: [
    { name: 'website_name', label: 'Website name', required: true, maxLength: 120 },
    {
      name: 'website_description',
      label: 'Website description',
      type: 'textarea',
      maxLength: 500,
    },
    {
      name: 'default_language',
      label: 'Default language',
      type: 'language',
      required: true,
      maxLength: 10,
    },
    { name: 'default_timezone', label: 'Default timezone', required: true, maxLength: 80 },
    { name: 'contact_email', label: 'Contact email', type: 'email', maxLength: 254 },
    {
      name: 'public_maintenance_message',
      label: 'Public maintenance message',
      type: 'textarea',
      maxLength: 500,
    },
  ],
  seo: [
    { name: 'default_seo_title', label: 'Default SEO title', maxLength: 120 },
    {
      name: 'default_seo_description',
      label: 'Default SEO description',
      type: 'textarea',
      maxLength: 320,
    },
  ],
};

const titles = { general: 'General settings', seo: 'SEO settings', features: 'Feature flags' };
const descriptions = {
  general: 'Manage JobsMitra’s platform defaults and public contact details.',
  seo: 'Maintain the default title and description for future public SEO.',
  features: 'Review feature flags and their current status.',
};

export function Settings({ section }: { section: keyof SettingsData }) {
  const settings = useAdminData<SettingsData>('admin/settings');
  const values = settings.result?.data;
  return (
    <div className="space-y-5">
      <PageIntro title={titles[section]} detail={descriptions[section]} />
      {!values ? (
        <LoadState error={settings.error} reload={settings.reload} />
      ) : section === 'features' ? (
        values.features.length ? (
          <Card>
            <ul className="divide-y divide-border">
              {values.features.map((flag) => (
                <li
                  key={flag.key}
                  className="flex flex-wrap items-start justify-between gap-4 py-3"
                >
                  <div>
                    <h2 className="font-semibold">{humanLabel(flag.key)}</h2>
                    {flag.description && (
                      <p className="text-sm text-text-secondary">{flag.description}</p>
                    )}
                  </div>
                  <Badge tone={flag.enabled ? 'success' : 'neutral'}>
                    {flag.enabled ? 'Enabled' : 'Disabled'}
                  </Badge>
                </li>
              ))}
            </ul>
          </Card>
        ) : (
          <EmptyState
            title="No feature flags configured"
            description="Available flags will appear here when their modules are ready."
          />
        )
      ) : (
        <SettingsForm key={section} section={section} values={values[section]} />
      )}
    </div>
  );
}

function SettingsForm({
  section,
  values,
}: {
  section: 'general' | 'seo';
  values: Record<string, string | null>;
}) {
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');
  const [pending, setPending] = useState(false);

  async function onSubmit(event: SubmitEvent<HTMLFormElement>) {
    event.preventDefault();
    const patch = Object.fromEntries(new FormData(event.currentTarget));
    setPending(true);
    setError('');
    setNotice('');
    try {
      await adminRequest('admin/settings', 'PATCH', { section, values: patch });
      setNotice('Settings saved.');
    } catch (error) {
      setError(error instanceof Error ? error.message : 'Settings could not be saved.');
    } finally {
      setPending(false);
    }
  }

  return (
    <Card>
      <form onSubmit={onSubmit} className="max-w-xl space-y-4">
        {fields[section].map(({ name, label, maxLength, type, required }) => (
          <Field id={name} key={name} label={label}>
            {type === 'textarea' ? (
              <textarea
                id={name}
                name={name}
                className="jm-control w-full"
                maxLength={maxLength}
                defaultValue={values[name] ?? ''}
                rows={3}
              />
            ) : type === 'language' ? (
              <select
                id={name}
                name={name}
                className="jm-control w-full"
                defaultValue={values[name] ?? 'en'}
              >
                <option value="en">English</option>
                <option value="gu">ગુજરાતી</option>
              </select>
            ) : (
              <Input
                id={name}
                name={name}
                type={type ?? 'text'}
                maxLength={maxLength}
                defaultValue={values[name] ?? ''}
                required={required}
              />
            )}
          </Field>
        ))}
        {error && <Alert tone="error">{error}</Alert>}
        {notice && <Alert tone="success">{notice}</Alert>}
        <Button type="submit" pending={pending}>
          Save settings
        </Button>
      </form>
    </Card>
  );
}
