// Máscara (11) 91234-5678 enquanto a pessoa digita. Aceita colar o número com +55 na frente.
export function mascararTelefone(valor: string): string {
  let digitos = valor.replace(/\D/g, '');
  if (digitos.length > 11 && digitos.startsWith('55')) {
    digitos = digitos.slice(2);
  }
  digitos = digitos.slice(0, 11);

  if (digitos.length === 0) {
    return '';
  }
  if (digitos.length <= 2) {
    return `(${digitos}`;
  }
  if (digitos.length <= 7) {
    return `(${digitos.slice(0, 2)}) ${digitos.slice(2)}`;
  }
  return `(${digitos.slice(0, 2)}) ${digitos.slice(2, 7)}-${digitos.slice(7)}`;
}

// Mesma regra da API: celular com DDD (sem zero) + 9 + 8 dígitos.
export function telefoneValido(valor: string): boolean {
  return /^[1-9]{2}9\d{8}$/.test(valor.replace(/\D/g, ''));
}
