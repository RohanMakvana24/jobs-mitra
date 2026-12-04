export const masterBase = '/admin/master-data';
export const masterApi = 'admin/master-data';

export type MasterField = {
  key: string;
  label: string;
  type?: 'text' | 'number' | 'url' | 'multiline' | 'select' | 'relation' | 'relations' | 'date';
  required?: boolean;
  related?: string;
  options?: readonly (readonly [string, string])[];
  hint?: string;
};

const nameFields: MasterField[] = [
  { key: 'name_en', label: 'English name', required: true },
  { key: 'name_gu', label: 'Gujarati name' },
  {
    key: 'slug',
    label: 'Unique slug',
    required: true,
    hint: 'Use lowercase letters, numbers and hyphens.',
  },
];
const description: MasterField = { key: 'description', label: 'Description', type: 'multiline' };
const order: MasterField = { key: 'sort_order', label: 'Display order', type: 'number' };
const shortName: MasterField = { key: 'short_name', label: 'Short name' };
const website: MasterField = {
  key: 'official_website_url',
  label: 'Official website',
  type: 'url',
};

export type MasterModule = {
  label: string;
  singular: string;
  detail: string;
  fields: MasterField[];
  csv: boolean;
};
export const modules: Record<string, MasterModule> = {
  departments: {
    label: 'Departments',
    singular: 'department',
    detail: 'Manage department identities and reporting hierarchies.',
    fields: [
      ...nameFields,
      shortName,
      { key: 'parent_id', label: 'Parent department', type: 'relation', related: 'departments' },
      website,
      order,
      description,
    ],
    csv: true,
  },
  organizations: {
    label: 'Organizations',
    singular: 'organization',
    detail: 'Manage recruitment authorities and their departmental affiliations.',
    fields: [
      ...nameFields,
      shortName,
      { key: 'acronym', label: 'Acronym' },
      { key: 'department_id', label: 'Department', type: 'relation', related: 'departments' },
      { key: 'organization_type', label: 'Organization type' },
      { key: 'jurisdiction', label: 'Jurisdiction' },
      website,
      order,
      description,
    ],
    csv: true,
  },
  'job-categories': {
    label: 'Job Categories',
    singular: 'job category',
    detail: 'Organize recruitment categories and parent categories.',
    fields: [
      ...nameFields,
      { key: 'parent_id', label: 'Parent category', type: 'relation', related: 'job-categories' },
      { key: 'icon', label: 'Icon identifier' },
      order,
      description,
    ],
    csv: true,
  },
  qualifications: {
    label: 'Qualifications',
    singular: 'qualification',
    detail: 'Manage canonical qualifications separately from legal eligibility.',
    fields: [
      ...nameFields,
      shortName,
      { key: 'level', label: 'Qualification level' },
      { key: 'education_stream', label: 'Education stream' },
      order,
      description,
    ],
    csv: true,
  },
  specializations: {
    label: 'Specializations',
    singular: 'specialization',
    detail: 'Link each specialization to its valid qualification records.',
    fields: [
      ...nameFields,
      {
        key: 'qualification_id',
        label: 'Primary qualification',
        type: 'relation',
        related: 'qualifications',
        required: true,
      },
      {
        key: 'qualification_ids',
        label: 'Additional qualifications',
        type: 'relations',
        related: 'qualifications',
      },
    ],
    csv: true,
  },
  'qualification-aliases': {
    label: 'Qualification Aliases',
    singular: 'qualification alias',
    detail:
      'Review textual variants of canonical qualifications. Aliases do not establish legal equivalence.',
    fields: [
      { key: 'alias', label: 'Original alias', required: true },
      {
        key: 'qualification_id',
        label: 'Canonical qualification',
        type: 'relation',
        related: 'qualifications',
        required: true,
      },
      { key: 'language', label: 'Language code', hint: 'For example, en or gu.' },
      {
        key: 'verification_status',
        label: 'Verification status',
        type: 'select',
        options: [
          ['unreviewed', 'Unreviewed'],
          ['verified', 'Verified'],
          ['ambiguous', 'Ambiguous'],
        ],
      },
      { key: 'source_reference', label: 'Source reference' },
    ],
    csv: true,
  },
  'reservation-categories': {
    label: 'Reservation Categories',
    singular: 'reservation category',
    detail: 'Keep jurisdiction and reservation classification explicit.',
    fields: [
      ...nameFields,
      { key: 'code', label: 'Short code' },
      { key: 'jurisdiction', label: 'Jurisdiction' },
      {
        key: 'classification',
        label: 'Classification',
        type: 'select',
        options: [
          ['vertical', 'Vertical'],
          ['horizontal', 'Horizontal'],
        ],
      },
      {
        key: 'parent_id',
        label: 'Parent category',
        type: 'relation',
        related: 'reservation-categories',
      },
      order,
      description,
    ],
    csv: false,
  },
  states: {
    label: 'States',
    singular: 'state',
    detail: 'Manage state names and codes while preserving existing location links.',
    fields: [...nameFields, { key: 'code', label: 'State code', required: true }, order],
    csv: true,
  },
  districts: {
    label: 'Districts',
    singular: 'district',
    detail: 'Manage district records and retain historical location identities.',
    fields: [
      ...nameFields,
      { key: 'code', label: 'District code' },
      {
        key: 'state_id',
        label: 'Parent state',
        type: 'relation',
        related: 'states',
        required: true,
      },
      order,
    ],
    csv: true,
  },
  'employment-types': {
    label: 'Employment Types',
    singular: 'employment type',
    detail: 'Maintain configurable employment classifications.',
    fields: [...nameFields, order],
    csv: true,
  },
  'examination-types': {
    label: 'Examination Types',
    singular: 'examination type',
    detail: 'Maintain examination stage classifications.',
    fields: [...nameFields, order],
    csv: true,
  },
};
