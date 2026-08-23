export function onlyDigits(value:string):string{
  return String(value||'').replace(/\D/g,'');
}

export function normalizeBrazilianPhone(value:string):string{
  let digits=onlyDigits(value);
  if(digits.length>11&&digits.startsWith('55'))digits=digits.slice(2);
  return digits.slice(0,11);
}

export function formatBrazilianPhone(value:string):string{
  const digits=normalizeBrazilianPhone(value);
  if(!digits)return '';
  if(digits.length<=2)return `(${digits}`;

  const ddd=digits.slice(0,2);
  const local=digits.slice(2);
  const prefixLength=local.length>8?5:4;
  const prefix=local.slice(0,prefixLength);
  const suffix=local.slice(prefixLength);

  if(!suffix)return `(${ddd}) ${prefix}`;
  return `(${ddd}) ${prefix}-${suffix}`;
}

export function formatBirthDate(value:string):string{
  const raw=String(value||'').trim();
  const apiDate=raw.match(/^(\d{4})-(\d{2})-(\d{2})(?:T.*)?$/);
  if(apiDate)return `${apiDate[3]}/${apiDate[2]}/${apiDate[1]}`;

  const digits=onlyDigits(raw).slice(0,8);
  if(digits.length<=2)return digits;
  if(digits.length<=4)return `${digits.slice(0,2)}/${digits.slice(2)}`;
  return `${digits.slice(0,2)}/${digits.slice(2,4)}/${digits.slice(4)}`;
}

export function birthDateToApi(value:string):string|null|undefined{
  const raw=String(value||'').trim();
  if(!raw)return null;

  const display=raw.match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
  if(!display)return undefined;

  const day=Number(display[1]);
  const month=Number(display[2]);
  const year=Number(display[3]);
  const date=new Date(Date.UTC(year,month-1,day));
  if(date.getUTCFullYear()!==year||date.getUTCMonth()!==month-1||date.getUTCDate()!==day)return undefined;

  return `${String(year).padStart(4,'0')}-${String(month).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
}
