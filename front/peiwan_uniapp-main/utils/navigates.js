const navto = {
    product: "/pages/shop/index",
    post: "/pages/home/index",
    merchant: "/pages/home/club/list",
    game: "/pages/team/game-category",
    game_zone: "/pages/home/zone-list",
};
const navtovalue = {
    product: "/pages/shop/detail",
    post: "/pages/home/post-detail",
    merchant: "/pages/home/club/detail",
    game: "/pages/team/game-list",
    game_zone: "/pages/home/zone-detail",
};
const navigateToPage = (type, value, name, id) => {
    if (type == 'none') return uni.navigateTo({ url: "/pages/message/noticeDetail?id=" + id })
    let url = navto[type]
    let params = {}
    if (value) {
        url = navtovalue[type]
        switch (type) {
            case 'product':
            case 'post':
            case 'game_zone':
            case 'merchant':
                params.id = value
                break;
            case 'game':
                params.gameId = value
                params.gameName = name
                break;
            case 'page':
                url = value
                break;
        }
    }
    console.log(url)

    uni.navigateTo({
        url: url,
        params: params,
    });
}
export default navigateToPage;