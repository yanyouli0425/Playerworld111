import authRequest from "@/utils/authRequest";

export type SyncPayStatusParams = {
  biz_type: string;
  order_no: string;
  pay_type: string;
};

/** 轮询支付结果（未支付时可能返回非成功 code，需 silent） */
export const syncPayStatus = (data: SyncPayStatusParams) =>
  authRequest.post("/api/pay/syncPayStatus", data, { silent: true } as never);
