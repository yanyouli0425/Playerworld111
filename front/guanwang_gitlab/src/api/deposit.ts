import authRequest from "@/utils/authRequest";

export type DepositInfo = {
  accompany_id?: number;
  deposit?: number | string;
  deposit_status?: string;
  required_amount?: number | string;
  is_sufficient?: boolean;
};

export const getMyDeposit = () => authRequest.get("/api/deposit/getMyDeposit");

export const payDepositH5 = (data: {
  amount: number;
  pay_type: "wechat" | "alipay";
  return_url: string;
  quit_url: string;
  pay_client: "h5" | "pc";
}) => authRequest.post("/api/deposit/payDeposit", data);
