import { describe, expect, it } from 'vitest'
import type { LineCode } from '../../types'
import { groupedItr12Sections, helpForCode, sectionIdFor } from './itr12Layout'

const codes: LineCode[] = [
  {
    code: 'EMPLOYMENT',
    direction: 'inflow',
    deductible: false,
    category: 'income',
    itr12_section: 'irp5',
    label: 'Income received (IRP5 / IT3(a))',
    profile_types: ['personal'],
  },
  {
    code: 'INTEREST',
    direction: 'inflow',
    deductible: false,
    category: 'income',
    itr12_section: 'investment',
    label: 'Local interest',
    profile_types: ['personal', 'business', 'trust'],
  },
  {
    code: 'RENTAL',
    direction: 'inflow',
    deductible: false,
    category: 'income',
    itr12_section: 'rental',
    label: 'Rental income',
    profile_types: ['personal', 'business', 'trust'],
  },
  {
    code: 'SLIP_UNCLASSIFIED',
    direction: 'inflow',
    deductible: false,
    category: 'review',
    itr12_section: 'review',
    label: 'Unclassified slip',
    profile_types: ['personal', 'business', 'trust'],
  },
]

describe('ITR12 money layout', () => {
  it('groups expected fields into SARS ITR12 sections and hides review codes', () => {
    const sections = groupedItr12Sections(codes, 'personal')
    expect(sections.map((section) => section.id)).toEqual(['irp5', 'investment', 'rental'])
    expect(sections[0]?.codes[0]?.code).toBe('EMPLOYMENT')
    expect(sectionIdFor(codes[2]!)).toBe('rental')
    expect(helpForCode('EMPLOYMENT')).toBe(
      'Year total from the IRP5 or IT3(a) your employer (or fund) issued — income received, not each payslip. If you have more than one certificate, add each one as its own amount.',
    )
  })

  it('omits employment from a business profile', () => {
    const sections = groupedItr12Sections(codes, 'business')
    expect(sections.find((section) => section.id === 'irp5')).toBeUndefined()
    expect(sections.find((section) => section.id === 'investment')?.codes.map((c) => c.code)).toEqual([
      'INTEREST',
    ])
  })
})
