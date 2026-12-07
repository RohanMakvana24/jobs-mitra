import { discoveryMetadata, DiscoveryPage, type DiscoveryQuery } from '../discovery';

export function generateMetadata({ searchParams }: { searchParams: DiscoveryQuery }) {
  return discoveryMetadata(searchParams, true);
}

export default function Page({ searchParams }: { searchParams: DiscoveryQuery }) {
  return <DiscoveryPage searchParams={searchParams} archive />;
}
