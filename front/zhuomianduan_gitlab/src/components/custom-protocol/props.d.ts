export type ProtocolLinkItem = { id: number | string; label: string }

export const props: {
  modelValue: { type: BooleanConstructor; default: boolean }
  mode: { type: StringConstructor; default: string }
  protocolLinks: { type: ArrayConstructor; default: () => ProtocolLinkItem[] }
  serviceText: { type: StringConstructor; default: string }
  privacyText: { type: StringConstructor; default: string }
  linkClass: { type: StringConstructor; default: string }
  prefixText: { type: StringConstructor; default: string }
}
