import { useState } from 'react'
import { Input } from '@property-system/ui'
import type { TaxEntity } from '../../types'
import { DateOfBirthField } from './DateOfBirthField'
import {
  dateOfBirthFromIdentityNumber,
  MARITAL_STATUS_OPTIONS,
  MARRIAGE_TYPE_OPTIONS,
  SELECT_CLASS,
  TAX_RESIDENCY_OPTIONS,
} from './particulars'

export function readParticulars(form: FormData) {
  const maritalStatus = String(form.get('marital_status') || '') || null
  const name = form.has('name') ? String(form.get('name') || '') : undefined
  return {
    ...(name !== undefined ? { name } : {}),
    tax_reference_number: String(form.get('tax_reference_number') || '') || null,
    identity_number: String(form.get('identity_number') || '') || null,
    tax_residency: String(form.get('tax_residency') || '') || null,
    date_of_birth: String(form.get('date_of_birth') || '') || null,
    has_disability: form.get('has_disability') === 'on',
    medical_scheme_member_months: Number(form.get('medical_scheme_member_months') || 0),
    medical_scheme_dependants: Number(form.get('medical_scheme_dependants') || 0),
    marital_status: maritalStatus,
    marriage_type:
      maritalStatus === 'married' ? String(form.get('marriage_type') || '') || null : null,
  }
}

export function TaxpayerParticularsFields({
  entity,
  showPersonal,
  includeName = false,
}: {
  entity?: Partial<TaxEntity>
  showPersonal: boolean
  includeName?: boolean
}) {
  const [maritalStatus, setMaritalStatus] = useState(entity?.marital_status ?? '')
  const [marriageType, setMarriageType] = useState(entity?.marriage_type ?? '')
  const [dateOfBirth, setDateOfBirth] = useState(entity?.date_of_birth ?? '')

  return (
    <>
      {includeName && (
        <Input
          name="name"
          label="Full name"
          defaultValue={entity?.name ?? ''}
          required
          helperText="Surname and first names as they appear on the ITR12."
        />
      )}
      <Input
        name="tax_reference_number"
        label="Income tax reference number"
        defaultValue={entity?.tax_reference_number ?? ''}
        helperText="SARS ITR12 taxpayer reference"
      />
      <label className="text-sm font-medium text-slate-300">
        Tax residency
        <select name="tax_residency" defaultValue={entity?.tax_residency ?? 'ZA'} className={SELECT_CLASS}>
          {TAX_RESIDENCY_OPTIONS.map((option) => (
            <option key={option.value} value={option.value}>
              {option.label}
            </option>
          ))}
        </select>
      </label>

      {showPersonal && (
        <>
          <Input
            name="identity_number"
            label="Identity number"
            defaultValue={entity?.identity_number ?? ''}
            inputMode="numeric"
            maxLength={13}
            helperText="13-digit RSA ID. Date of birth is filled from the first six digits if you have not set it yet."
            onBlur={(e) => {
              if (dateOfBirth) return
              const derived = dateOfBirthFromIdentityNumber(e.target.value)
              if (derived) setDateOfBirth(derived)
            }}
          />
          <DateOfBirthField name="date_of_birth" value={dateOfBirth} onChange={setDateOfBirth} />

          <label className="text-sm font-medium text-slate-300">
            Marital status
            <select
              name="marital_status"
              aria-label="Marital status"
              value={maritalStatus}
              onChange={(e) => {
                setMaritalStatus(e.target.value)
                if (e.target.value !== 'married') setMarriageType('')
              }}
              className={SELECT_CLASS}
            >
              <option value="">Select…</option>
              {MARITAL_STATUS_OPTIONS.map((option) => (
                <option key={option.value} value={option.value}>
                  {option.label}
                </option>
              ))}
            </select>
          </label>

          {maritalStatus === 'married' && (
            <label className="text-sm font-medium text-slate-300">
              Nature of marriage
              <select
                name="marriage_type"
                aria-label="Nature of marriage"
                value={marriageType}
                onChange={(e) => setMarriageType(e.target.value)}
                required
                className={SELECT_CLASS}
              >
                <option value="">Select…</option>
                {MARRIAGE_TYPE_OPTIONS.map((option) => (
                  <option key={option.value} value={option.value}>
                    {option.label}
                  </option>
                ))}
              </select>
            </label>
          )}

          <Input
            name="medical_scheme_member_months"
            label="Medical scheme months this year"
            type="number"
            min={0}
            max={12}
            defaultValue={entity?.medical_scheme_member_months ?? 0}
            helperText="ITR12 medical scheme fees tax credit — months you were a member (0–12)."
          />
          <Input
            name="medical_scheme_dependants"
            label="Medical scheme dependants"
            type="number"
            min={0}
            defaultValue={entity?.medical_scheme_dependants ?? 0}
          />
          <label className="flex items-center gap-2 text-sm text-slate-300 sm:col-span-2">
            <input type="checkbox" name="has_disability" defaultChecked={entity?.has_disability} />
            Disability (qualifying person — additional medical expenses / AMTC)
          </label>
        </>
      )}
    </>
  )
}
