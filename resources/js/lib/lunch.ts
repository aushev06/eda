/** Name given to customers who signed in by phone and have not introduced themselves yet. */
const PLACEHOLDER_NAME = 'Гость';

/** Name to prefill where a real one is needed: it is written on every lunch. */
export function initialCustomerName(customer: { name: string } | null): string {
    return customer && customer.name !== PLACEHOLDER_NAME ? customer.name : '';
}
