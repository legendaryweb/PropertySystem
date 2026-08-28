import type { OwnershipEntity, Property } from '../types'

export const personalEntity: OwnershipEntity = {
  id: 'e1',
  kind: 'personal',
  legal_name: 'Personal',
  registration_number: null,
  tax_number: null,
  tax_entity_id: null,
  tax_profile_id: null,
  grant_level: 'owner',
  grants: [{ user_id: 1, email: 'admin@pmd.local', name: 'PMD Admin', grant_level: 'owner' }],
  created_at: '',
  updated_at: '',
}

export const laRaigne: Property = {
  id: 'p1',
  ownership_entity_id: 'e1',
  property_uid: 'uid-1',
  label: 'La Raigne 12',
  erf_number: '1234',
  scheme_name: null,
  scheme_number: null,
  unit_number: '12',
  purchase_id: 'pur-1',
  purchase_price: '1050000.00',
  valuation: '0.00',
  valuation_basis: null,
  bond_bank: null,
  currency: 'ZAR',
  checksum: 'sha256:abc',
}
