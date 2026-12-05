import request from "@/utils/request";

// 示例 API
export const getDownloadLinks = () => {
  return request({
    url: `/api/official/getDownloadLinks`,
    method: "get",
  });
};
export const getBannerList = (type: string) => {
  return request({
    url: `/api/official/getBannerList`,
    method: "get",
    params: { type },
  });
};

export const getActivityList = () => {
  return request({
    url: `/api/official/getActivityList`,
    method: "get",
  });
};
export const getActivityDetail = (id: string | number) => {
  return request({
    url: `/api/official/getActivityDetail`,
    method: "get",
    params: { id },
  });
};
export const getHelpList = () => {
  return request({
    url: `/api/official/getHelpList`,
    method: "get",
  });
};
export const getContactInfo = () => {
  return request({
    url: `/api/official/getContactInfo`,
    method: "get",
  });
};

