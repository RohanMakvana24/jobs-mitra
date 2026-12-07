'use client';

import { useState } from 'react';
import { Alert, Badge, Button, Card, EmptyState } from '@/components/ui';
import { Details, LoadState, PageIntro } from './management-ui';
import { ExternalAddress, RegistryLink } from './registry/ui';
import { useAdminData } from './requests';

export type Proposal = {
  kind?: string | null;
  title?: string | null;
  organization?: string | null;
  advertisement_number?: string | null;
  vacancies?: number | null;
  application_deadline?: string | null;
  apply_url?: string | null;
};

type Extraction = {
  id: number;
  extracted_record_id: number | null;
  status: string;
  title: string;
  source_url: string | null;
  error: string | null;
  proposal: Proposal | null;
};

const statusLabels: Record<string, string> = {
  pending: 'Queued',
  running: 'Reading source',
  processing: 'Extracting',
  success: 'Ready for review',
  failed: 'Failed',
};

export function ExtractionWorkspace({
  canBrowseSources,
  canVerify,
}: {
  canBrowseSources: boolean;
  canVerify: boolean;
}) {
  const [page, setPage] = useState(1);
  const extraction = useAdminData<Extraction[]>('admin/extraction?page=' + page);
  const pagination = extraction.result?.meta;

  return (
    <div className="space-y-5">
      <PageIntro
        title="AI extraction"
        detail="Track extraction requests and review unverified fields against their source."
        action={
          <Button variant="outline" onClick={extraction.reload}>
            Refresh queue
          </Button>
        }
      />
      {!extraction.result ? (
        <LoadState {...extraction} />
      ) : extraction.result.data.length ? (
        <div className="space-y-3">
          {extraction.result.data.map((row) => (
            <Card className="space-y-4" key={row.id}>
              <div className="flex flex-wrap items-start justify-between gap-2">
                <h2 className="min-w-0 text-lg font-semibold break-words">
                  {row.title || 'Untitled discovery'}
                </h2>
                <Badge tone={row.error ? 'warning' : row.proposal ? 'information' : 'neutral'}>
                  <span className="capitalize">
                    {statusLabels[row.status] ?? row.status.replaceAll('_', ' ')}
                  </span>
                </Badge>
              </div>
              <p className="text-sm text-text-secondary">
                <ExternalAddress address={row.source_url} />
              </p>
              {row.error && <Alert tone="warning">{row.error.replaceAll('_', ' ')}</Alert>}
              {row.extracted_record_id && canVerify && (
                <RegistryLink
                  secondary
                  href={'/admin/automation/verification/' + row.extracted_record_id}
                >
                  Verify against official evidence
                </RegistryLink>
              )}
              {row.proposal && (
                <details className="border-t border-border pt-3">
                  <summary className="w-fit cursor-pointer font-semibold">Review proposal</summary>
                  <div className="mt-3">
                    <Details
                      values={[
                        ['Title', row.proposal.title],
                        ['Kind', row.proposal.kind?.replaceAll('_', ' ')],
                        ['Organization', row.proposal.organization],
                        ['Advertisement number', row.proposal.advertisement_number],
                        ['Vacancies', row.proposal.vacancies],
                        ['Application deadline', row.proposal.application_deadline],
                        [
                          'Application URL',
                          <ExternalAddress key="apply-url" address={row.proposal.apply_url} />,
                        ],
                      ]}
                    />
                  </div>
                </details>
              )}
            </Card>
          ))}
          {pagination && pagination.last_page > 1 && (
            <div className="flex flex-wrap items-center gap-3 text-sm text-text-secondary">
              <Button variant="outline" disabled={page <= 1} onClick={() => setPage(page - 1)}>
                Previous
              </Button>
              <span>
                Page {page} of {pagination.last_page}
              </span>
              <Button
                variant="outline"
                disabled={page >= pagination.last_page}
                onClick={() => setPage(page + 1)}
              >
                Next
              </Button>
            </div>
          )}
        </div>
      ) : (
        <EmptyState
          title="No extraction requests"
          description={
            canBrowseSources
              ? 'Open a supported source’s Discovered Items tab to queue an item.'
              : 'Queued discoveries will appear here.'
          }
          action={
            canBrowseSources && (
              <RegistryLink href="/admin/automation/sources">Source Registry</RegistryLink>
            )
          }
        />
      )}
    </div>
  );
}
