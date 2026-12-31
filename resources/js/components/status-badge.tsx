import { Badge } from '@/components/ui/badge';

const statusColors: Record<string, string> = {
  pending: 'bg-warning/10 text-warning border-warning/30',
  confirmed: 'bg-primary/10 text-primary border-primary/30',
  processing: 'bg-blue/10 text-blue border-blue/30',
  packed: 'bg-indigo/10 text-indigo border-indigo/30',
  shipped: 'bg-cyan/10 text-cyan border-cyan/30',
  delivered: 'bg-success/10 text-success border-success/30',
  cancelled: 'bg-destructive/10 text-destructive border-destructive/30',
  refunded: 'bg-muted/10 text-muted border-muted/30',
  authorized: 'bg-info/10 text-info border-info/30',
  paid: 'bg-success/10 text-success border-success/30',
  failed: 'bg-destructive/10 text-destructive border-destructive/30',
  partially_refunded: 'bg-warning/10 text-warning border-warning/30',
};

export function StatusBadge({ status }: { status: string }) {
  const label = status.replaceAll('_', ' ').replace(/\b\w/g, (char) => char.toUpperCase());
  const variant = statusColors[status] ?? 'bg-secondary/10 text-secondary border-secondary/30';

  return (
    <Badge variant="outline" className={variant}>
      {label}
    </Badge>
  );
}

export function OrderStatusBadge({ status }: { status: string }) {
  return <StatusBadge status={status} />;
}