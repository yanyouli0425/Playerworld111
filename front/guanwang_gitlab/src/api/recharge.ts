import authRequest from "@/utils/authRequest";

export type DiamondPackage = {
  id: number | string;
  diamond_amount?: number | string;
  pay_amount?: number | string;
  bonus_diamond?: number | string;
};

export const getDiamondPackageList = () =>
  authRequest.get("/api/income/getDiamondPackageList");

export const createRechargeOrder = (data: {
  recharge_type: "diamond" | "deposit_accompany";
  pay_type: "wechat" | "alipay";
  return_url: string;
  quit_url: string;
  pay_client: "h5" | "pc";
  package_id?: number;
  amount?: number;
}) => authRequest.post("/api/income/createRechargeOrder", data);
