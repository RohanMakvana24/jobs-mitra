# Component library

`frontend/src/components/ui.tsx` exports Button, Field, Input, Card, Badge, Alert, Spinner, Skeleton, and EmptyState. For example, use `<Button type="submit" pending={saving}>Save</Button>`. Match each Field ID to its input ID and associate available hints and errors with `aria-describedby`.

`dialog.tsx` exports Dialog with a `drawer` option. `data-table.tsx` exports a client-side DataTable with filtering, sorting and pagination. `recruitment.tsx` exports RecruitmentCard, RecruitmentTimeline, ImportantDates and DocumentCard.

`src/components/ui/shadcn-studio-login-page-01.tsx` is the shadcn-style authentication component adapted from Anthropic's frontend-design workflow. It exports `Login`, `AuthShell`, and the form primitives (Button, Card, Field, Input, InputGroup, Checkbox, Separator). `src/app/(auth)/auth-form.tsx` uses it for all six authentication modes. Quick-login buttons navigate to real routes; they do not bypass authentication. No social sign-in or magic-link flow is shown until a real endpoint exists.
