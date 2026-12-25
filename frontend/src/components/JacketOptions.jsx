import { useRef, useState } from 'react'
import { inUnit, rowLabel } from '../lib/jacket'

const names = {
  chest: 'الصدر', shoulder: 'الكتف', sleeve: 'الكم', length: 'الطول', waist: 'الخصر', hip: 'الورك',
  biceps: 'العضد', elbow: 'المرفق', cuff: 'المعصم', armhole: 'فتحة الذراع',
  style: 'الطراز', grade: 'درجة الجلد', lining: 'البطانة', closure: 'الإغلاق', collar: 'الياقة',
  fit: 'القصة', lead_time: 'مدة التصنيع', policy: 'الشروط', men: 'رجالي', women: 'نسائي', unisex: 'للجنسين',
  ready_stock: 'من المخزون', made_to_order: 'تصنيع حسب الطلب', pre_order: 'طلب مسبق', enquiry_only: 'للاستفسار فقط',
}
const fieldClass = 'border border-gold/40 bg-dark px-3 py-3 text-white text-sm w-full min-w-0'
const label = (key, ar) => ar ? names[key] : key.replaceAll('_', ' ')
const sizeName = (size, ar) => size === 'Custom Size' && ar ? 'مقاس خاص' : size

function Guide({ guide, ar }) {
  const dialog = useRef(null)
  const [unit, setUnit] = useState('cm')
  const columns = Object.keys(names).filter(key => guide.rows.some(row => row[key] != null))
  const title = ar ? 'دليل المقاسات' : 'Size guide'
  return <>
    <button type="button" className="text-gold underline py-3" onClick={() => dialog.current.showModal()}>{title}</button>
    <dialog ref={dialog} aria-label={title} className="m-auto w-[92vw] max-w-3xl max-h-[82dvh] bg-dark text-white border border-gold/40 p-5 backdrop:bg-black/80">
      <form method="dialog"><button className="float-end text-gold p-2">{ar ? 'إغلاق' : 'Close'} ×</button></form>
      <h2 className="text-gold text-2xl font-serif">{title}</h2>
      <p className="my-3">{label(guide.audience, ar)} · {guide.kind === 'body' ? (ar ? 'قياسات الجسم' : 'Body measurements') : (ar ? 'قياسات القطعة' : 'Garment measurements')}</p>
      <p className="whitespace-pre-line">{ar ? guide.instructions_ar : guide.instructions}</p>
      <button type="button" className="text-gold py-4 underline" onClick={() => setUnit(unit === 'cm' ? 'in' : 'cm')}>{unit === 'cm' ? (ar ? 'سم ← بوصة' : 'cm → inches') : (ar ? 'بوصة ← سم' : 'inches → cm')}</button>
      <div className="overflow-x-auto">
        <table className="w-full text-sm text-start whitespace-nowrap">
          <thead><tr><th className="p-3">{ar ? 'المقاس' : 'Size'}</th>{columns.map(key => <th key={key} className="p-3 capitalize">{label(key, ar)} ({unit})</th>)}</tr></thead>
          <tbody>{guide.rows.map(row => <tr key={row.size} className="text-center border-t border-gold/20"><th className="p-3">{sizeName(row.size, ar)}</th>{columns.map(key => <td key={key} dir="ltr">{row[key] ? inUnit(row[key], unit) : '—'}</td>)}</tr>)}</tbody>
        </table>
      </div>
    </dialog>
  </>
}

export function JacketOptions({ jacket, variant, select, ar }) {
  const rows = jacket.variants
  const colors = [...new Set(rows.map(row => row.color))]
  const value = key => jacket[key + (ar ? '_ar' : '')]
  return <section dir={ar ? 'rtl' : 'ltr'} className="mb-6 space-y-3 text-sm text-white/80 text-start">
    <p className="text-gold capitalize">{label(jacket.gender, ar)} · {label(jacket.mode, ar)}</p>
    {['style','grade','lining','closure','collar','fit','lead_time','policy'].map(key => value(key) && <p key={key} className="whitespace-pre-line"><span className="capitalize text-gold">{label(key, ar)}: </span>{value(key)}</p>)}
    {jacket.guide && <Guide guide={jacket.guide} ar={ar} />}
    <fieldset><legend className="mb-2">{ar ? 'اللون' : 'Colour'}</legend>
      <div className="flex flex-wrap gap-2">{colors.map(color => {
        const choices = rows.filter(row => row.color === color)
        return <button key={color} type="button" className="px-4 py-3 border border-white/30 aria-pressed:border-gold aria-pressed:text-gold" aria-pressed={variant?.color === color}
          onClick={() => select(choices.find(row => row.available && row.size === variant?.size) || choices.find(row => row.available) || choices[0])}>{ar ? choices[0].color_ar : color}</button>
      })}</div>
    </fieldset>
    <fieldset><legend className="mb-2">{ar ? 'المقاس' : 'Size'}</legend>
      <div className="flex flex-wrap gap-2">{rows.filter(row => row.color === variant?.color).map(row =>
        <button key={row.id} type="button" className="min-w-12 px-3 py-3 border border-white/30 aria-pressed:border-gold aria-pressed:text-gold disabled:opacity-50 disabled:line-through" disabled={!row.available} aria-pressed={variant.id === row.id} onClick={() => select(row)}>{sizeName(row.size, ar)}</button>)}</div>
    </fieldset>
    {!variant?.available && <p role="status">{ar ? 'غير متوفر' : 'Unavailable'}</p>}
    {variant?.size === 'Custom Size' && <p>{ar ? 'أدخل قياساتك عند إتمام الطلب.' : 'Enter your measurements at checkout.'}</p>}
  </section>
}

export function Tailoring({ item, ar, value, change }) {
  const { guide, limits } = item.tailoring
  const update = (key, input) => change({ ...value, [key]: input })
  return <fieldset className="space-y-4 border border-gold/30 p-4 my-5 min-w-0" dir={ar ? 'rtl' : 'ltr'} data-clarity-mask="true" autoComplete="off">
    <legend className="text-gold px-2">{rowLabel({ ...item, color: item.colorName, color_ar: item.colorAr }, ar)}</legend>
    <p>{ar ? guide.instructions_ar : guide.instructions}</p>
    <p className="text-sm text-white/75">{ar ? 'تُحفظ هذه القياسات مع طلبك لأغراض الخياطة. لا ترسل قياساتك عبر واتساب.' : 'These measurements are saved with this order for tailoring. Do not send them by WhatsApp.'}</p>
    <p>{ar ? 'قياسات الجسم فقط. لا تكتب معلومات الاتصال.' : 'Body measurements only. Do not include contact details.'}</p>
    <p className="text-sm text-white/75">{ar ? 'تُحفظ القياسات مع الطلب لأغراض الخياطة فقط. لا ترسلها عبر واتساب.' : 'Measurements are saved with your order for tailoring. Do not send them via WhatsApp.'}</p>
    <label className="block">{ar ? 'الوحدة' : 'Unit'}
      <select className={fieldClass} value={value.unit} onChange={event => change({ unit: event.target.value, fit: value.fit, notes: value.notes })}>
        <option value="cm">{ar ? 'سم' : 'Centimetres'}</option><option value="in">{ar ? 'بوصة' : 'Inches'}</option>
      </select>
    </label>
    <div className="grid sm:grid-cols-2 gap-3">
      {limits.map(({ field, min, max, required }) => <label key={field} className="capitalize">{label(field, ar)} {required ? '*' : ''} <bdi>{inUnit(min,value.unit)}–{inUnit(max,value.unit)} {value.unit}</bdi>
        <input type="number" step="any" min={Math.ceil(min / (value.unit === 'in' ? 2.54 : 1) * 1000 - 1e-7) / 1000} max={Math.floor(max / (value.unit === 'in' ? 2.54 : 1) * 1000 + 1e-7) / 1000} required={required} autoComplete="off" className={fieldClass} value={value[field] ?? ''} onChange={event => update(field, event.target.value)} />
      </label>)}
    </div>
    <label className="block">{ar ? 'القصة المفضلة' : 'Fit preference'}<select className={fieldClass} value={value.fit ?? ''} onChange={event => update('fit',event.target.value)}>
      <option value="">—</option><option value="regular">{ar ? 'عادية' : 'Regular'}</option><option value="slim">{ar ? 'ضيقة' : 'Slim'}</option><option value="relaxed">{ar ? 'واسعة' : 'Relaxed'}</option>
    </select></label>
    <label className="block">{ar ? 'ملاحظات الخياطة' : 'Tailoring notes'}<textarea maxLength={600} className={fieldClass} autoComplete="off" value={value.notes ?? ''} onChange={event => update('notes',event.target.value)} /></label>
  </fieldset>
}
