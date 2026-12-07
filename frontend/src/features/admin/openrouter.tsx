'use client';

import { useId, useState, type FormEvent } from 'react';
import { Alert, Badge, Button, Card, EmptyState, Field, Input } from '@/components/ui';
import { LoadState, PageIntro } from './management-ui';
import { adminRequest, useAdminData } from './requests';

type OpenRouterKey = {
  id: number;
  label: string;
  last_four: string;
  priority: number;
  enabled: boolean;
  status: 'untested' | 'valid' | 'invalid' | 'unavailable';
};

const endpoint = 'admin/openrouter/keys';
const testMessages = {
  untested: 'The key has yet to be tested.',
  valid: 'OpenRouter verified the key.',
  invalid: 'OpenRouter rejected the key.',
  unavailable: 'OpenRouter could not verify the key. Try again shortly.',
};

export function OpenRouterSettings() {
  const keys = useAdminData<OpenRouterKey[]>(endpoint);
  const [notice, setNotice] = useState('');

  function refresh(message: string) {
    setNotice(message);
    keys.reload();
  }

  return (
    <div className="space-y-5">
      <PageIntro
        title="OpenRouter keys"
        detail="Manage the credentials used for AI extraction. Lower priority numbers are tried first."
      />
      <Card className="space-y-4">
        <h2 className="text-lg font-semibold">Add a key</h2>
        <KeyForm onSaved={refresh} />
      </Card>
      {notice && <Alert>{notice}</Alert>}
      {!keys.result ? (
        <LoadState {...keys} />
      ) : keys.result.data.length ? (
        <div className="space-y-3">
          {keys.result.data.map((row) => (
            <Card key={row.id} className="space-y-4">
              <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0">
                  <h2 className="text-lg font-semibold break-words">{row.label}</h2>
                  <p className="text-sm text-text-secondary">Key ending in {row.last_four}</p>
                </div>
                <div className="flex flex-wrap gap-2">
                  <Badge>{row.enabled ? 'Enabled' : 'Disabled'}</Badge>
                  <Badge
                    tone={
                      row.status === 'valid'
                        ? 'success'
                        : row.status === 'untested'
                          ? 'neutral'
                          : 'warning'
                    }
                  >
                    <span className="capitalize">{row.status}</span>
                  </Badge>
                </div>
              </div>
              <KeyForm row={row} onSaved={refresh} />
            </Card>
          ))}
        </div>
      ) : (
        <EmptyState
          title="No OpenRouter keys"
          description="Add a key to configure extraction access."
        />
      )}
    </div>
  );
}

function KeyForm({ row, onSaved }: { row?: OpenRouterKey; onSaved: (message: string) => void }) {
  const id = useId();
  const [pending, setPending] = useState<'save' | 'test'>();
  const [error, setError] = useState('');
  const path = row ? endpoint + '/' + row.id : endpoint;

  async function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    const form = event.currentTarget;
    const values = new FormData(form);
    const key = String(values.get('key') ?? '').trim();
    // Clear the secret immediately and keep it out of React state.
    (form.elements.namedItem('key') as HTMLInputElement).value = '';
    setError('');
    setPending('save');
    try {
      await adminRequest(path, row ? 'PATCH' : 'POST', {
        label: String(values.get('label')).trim(),
        priority: Number(values.get('priority')),
        ...(!row || key ? { key } : {}),
        ...(row ? { enabled: values.get('enabled') === 'true' } : {}),
      });
      if (!row) form.reset();
      onSaved(row ? 'OpenRouter key updated.' : 'OpenRouter key added.');
    } catch {
      setError('Could not save the key. Check the values and enter the key again if replacing it.');
    } finally {
      setPending(undefined);
    }
  }

  async function test() {
    setError('');
    setPending('test');
    try {
      const { data } = await adminRequest<OpenRouterKey>(path + '/test', 'POST');
      onSaved(testMessages[data.status]);
    } catch {
      setError('Could not test the key. Try again shortly.');
    } finally {
      setPending(undefined);
    }
  }

  return (
    <form className="max-w-xl space-y-4" onSubmit={save}>
      <fieldset disabled={Boolean(pending)} className="grid gap-3 sm:grid-cols-[1fr_8rem]">
        <Field id={id + '-label'} label="Label">
          <Input
            id={id + '-label'}
            name="label"
            maxLength={80}
            defaultValue={row?.label}
            required
          />
        </Field>
        <Field id={id + '-priority'} label="Priority">
          <Input
            id={id + '-priority'}
            name="priority"
            type="number"
            min={1}
            max={100}
            defaultValue={row?.priority ?? 10}
            required
          />
        </Field>
        <Field id={id + '-key'} label={row ? 'Replacement API key (optional)' : 'API key'}>
          <Input
            id={id + '-key'}
            name="key"
            type="password"
            autoComplete="new-password"
            spellCheck={false}
            required={!row}
          />
        </Field>
        {row && (
          <Field id={id + '-enabled'} label="Access">
            <select
              id={id + '-enabled'}
              name="enabled"
              defaultValue={String(row.enabled)}
              className="jm-control w-full"
            >
              <option value="true">Enabled</option>
              <option value="false">Disabled</option>
            </select>
          </Field>
        )}
      </fieldset>
      {error && <Alert tone="error">{error}</Alert>}
      <div className="flex flex-wrap gap-2">
        <Button type="submit" pending={pending === 'save'} disabled={pending === 'test'}>
          {row ? 'Save changes' : 'Add key'}
        </Button>
        {row && (
          <Button
            variant="outline"
            onClick={test}
            pending={pending === 'test'}
            disabled={pending === 'save'}
          >
            Test key
          </Button>
        )}
      </div>
    </form>
  );
}
