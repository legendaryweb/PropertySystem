# @property-system/ui

Shared UI component library for PropertySystem applications (PIP, TAX, PMD, DS).

## Features

- **React 19** compatible components
- **Tailwind 4** based styling with design tokens
- **TypeScript** first with full type safety
- Dark-first design system optimized for data-heavy applications

## Installation

This package is part of the PropertySystem monorepo and consumed as a workspace dependency.

In your application's `package.json`:

```json
{
  "dependencies": {
    "@property-system/ui": "workspace:*"
  }
}
```

## Usage

### Import Design Tokens

Add the design tokens CSS to your application's main CSS file:

```css
@import "@property-system/ui/tokens";
```

Or import directly in your application entry point if using Vite:

```typescript
import '@property-system/ui/tokens'
```

### Import Components

```tsx
import { Button, Input, Layout, Heading, Text } from '@property-system/ui'

function MyPage() {
  return (
    <div>
      <Heading>Welcome</Heading>
      <Text>This is a PropertySystem application</Text>
      <Input label="Email" type="email" />
      <Button variant="primary">Submit</Button>
    </div>
  )
}
```

### Layout Component

The `Layout` component provides a consistent application shell with sidebar navigation:

```tsx
import { Layout } from '@property-system/ui'
import { useAuth } from './auth/context'

function App() {
  const { user, logout, isLoading } = useAuth()

  return (
    <Layout
      appName="Property Intel"
      appSubtitle="Intelligence Platform"
      appIcon="PI"
      navItems={[
        { to: '/', label: 'Dashboard', icon: '◈' },
        { to: '/deals', label: 'Deals', icon: '◆' },
        { to: '/search', label: 'Search', icon: '⌕' },
      ]}
      user={user}
      onLogout={logout}
      isLoadingUser={isLoading}
    />
  )
}
```

## Components

### Button

Primary interactive element with multiple variants and sizes.

**Props:**
- `variant`: `'primary' | 'secondary' | 'ghost' | 'danger'` (default: `'primary'`)
- `size`: `'sm' | 'md' | 'lg'` (default: `'md'`)
- Standard HTML button attributes

```tsx
<Button variant="primary" size="md" onClick={handleClick}>
  Click me
</Button>
```

### Input

Text input field with label, error, and helper text support.

**Props:**
- `label`: Optional label text
- `error`: Error message (shows red border and error text)
- `helperText`: Helper text below input
- Standard HTML input attributes

```tsx
<Input 
  label="Email" 
  type="email" 
  placeholder="you@example.com"
  error={errors.email}
/>
```

### Typography

Semantic text components for consistent typography.

- `Heading`: Large page/section headings (h2)
- `Subheading`: Subsection headings (h3)
- `Text`: Body text (p)
- `Label`: Small labels/captions (span)

```tsx
<Heading>Page Title</Heading>
<Subheading>Section Title</Subheading>
<Text>Body text content</Text>
<Label>Small caption</Label>
```

### Layout, Page & PageHeader

Application shell and page chrome. List and dashboard routes should render `Page` (header + body) so the main pane is never a void.

```tsx
<Layout {...layoutProps}>
  {/* Routes render here via <Outlet /> */}
</Layout>

<Page
  title="Deals"
  subtitle="Track investment opportunities"
  actions={<Button>New Deal</Button>}
>
  {items.length === 0 ? (
    <EmptyState
      title="No deals yet"
      description="Ingest a listing to open the first deal."
      action={<Link to="/ingest"><Button>Ingest a listing</Button></Link>}
    />
  ) : (
    <DealList items={items} />
  )}
</Page>
```

### EmptyState & PageError

HTTP 200 with `[]` is emptiness, not a failure. Use `EmptyState` (title, one sentence, optional create CTA). Real 4xx/5xx/network failures use `PageError` with Retry — never a floating toast as the only UI.

```tsx
<EmptyState
  title="No ownership entities yet"
  description="Personal and business portfolios are separate profiles."
  action={<Link to="/entities"><Button>Add an entity</Button></Link>}
/>

<PageError
  title="Could not load ownership entities"
  message="Check your connection and try again."
  onRetry={() => refetch()}
/>
```

## Design Tokens

The kit includes a comprehensive set of design tokens in `src/tokens/index.css`:

- **Color Palette**: Slate scale (950-200) optimized for dark UI
- **Semantic Colors**: Fact (blue), Observation (amber), AI (purple)
- **Status Colors**: Success, danger, warning, info

All tokens are available as Tailwind classes (e.g., `bg-slate-950`, `text-fact`).

## Development

```bash
# Type check
npm run typecheck

# Lint
npm run lint
```

## Vite Configuration

If consuming in a Vite app, configure path resolution in `vite.config.ts`:

```typescript
import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'
import tailwindcss from '@tailwindcss/vite'

export default defineConfig({
  plugins: [react(), tailwindcss()],
  resolve: {
    alias: {
      '@property-system/ui': '/workspace/packages/ui/src',
    },
  },
})
```

## TypeScript Configuration

Add the kit to your `tsconfig` paths if needed:

```json
{
  "compilerOptions": {
    "paths": {
      "@property-system/ui": ["../../packages/ui/src"],
      "@property-system/ui/*": ["../../packages/ui/src/*"]
    }
  }
}
```
