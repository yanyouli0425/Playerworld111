// z-paging全局配置文件，注意避免更新时此文件被覆盖，若被覆盖，可在此文件中右键->点击本地历史记录，找回覆盖前的配置

export default {
	'auto': true, // z-paging mounted后自动调用reload方法
	'default-page-size': 10, // 配置分页默认pageSize为15
	'empty-view-text': '没有数据哦~', // 配置空数据图默认描述文字为：空空如也~~
	'refresher-default-text': '继续下拉刷新', // 自定义下拉刷新默认状态下的文字
	'refresher-pulling-text': '松开立即刷新', // 自定义下拉刷新松手立即刷新状态下的文字
	'refresher-refreshing-text': '正在刷新...', // 自定义下拉刷新刷新中状态下的文字
	'refresher-complete-text': '刷新成功', // 自定义下拉刷新刷新结束状态下的文字
	'empty-view-reload-text': '重新加载', // 空数据图点击重新加载文字
	'empty-view-error-text': '很抱歉，加载失败', // 空数据图“加载失败”描述文字
	'empty-view-img': '', // 空数据图图片 开头不要添加"@"
	'empty-view-error-img': '', // 空数据图“加载失败”图片
	'system-loading-text': '', // 显示系统Loading时显示的文字
	'show-empty-view-reload': false, // 是否显示空数据图重新加载按钮(无数据时)
	'show-empty-view-reload-when-error': true, // 加载失败时是否显示空数据图重新加载按钮
	'scroll-with-animation': false, // 在设置滚动条位置时使用动画过渡
	'show-refresher-when-reload': false, // 列表刷新时自动显示下拉刷新view
	'safe-area-inset-bottom': true, // 是否开启底部安全区域适配
	'use-safe-area-placeholder': true, // 开启底部安全区域适配后，是否使用placeholder形式实现。
	'show-refresher-update-time': true, //是否显示最后更新时间
	'auto-show-back-to-top': true, // 自动显示点击返回顶部按钮
	'back-to-top-img': 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAADAAAAAwCAYAAABXAvmHAAAC8klEQVR4AeyYO4jVQBSGE4VF8YFYW9rZWKjgo7ARtLKzslHZQktbeztLQXDdTuwERQQFFXwV2lpZ+MRXISgWWnn9/mxydzI3k01yJurCXM4/yZw5c87/z0wSuGuyVf4bTcBkMrkAvgLZU5ojY6xVdAEQnQN3IXsWbAWyvTS38J/gGtWiCoDgHOzugEPAN9VaICaqCCX1Cw3qQ6wif7AlgepFFaGELfW6DUF+HZFa+TbyhBSmmtFEKFmRdWhTkr/H/C7kCStMdaOIUKIi45DGIb9vwHzVNotQkgG1s8xIvqqp+iYRSlAl63yF/AaCdWyGrDxTayYOg0Voci3bSh3IbyRG7/k28reJ6WPisUjuk30mKVYTde0ECmjl7xPcRn6e8UXQZBdxfgEhu0KNXiI6CyCxyD+g8m4Qsvk8zxdCg/hfAX2V20Rcplbnj10nASTcROE+5HPimwx9+WsG2kSIU+dnQsHkC1tJ/iERlpVn+rKhohLxYdlbuxOvTiIUWJvpdhzyO12/d7/SsfHCl7qlCD1LJhFBAWOSX5KQZYh4l2WZSUSjAMhvIbGOTfSVJ2/NrCJmBJTkH1NldPLUKMwiYkYAGa+BHSBkpynY9qoMzZP/t5omkFPHSW+nN03j+MRVH7td3E9NzmmH1d9O5zAImR7YS6HBDv5aPT8eEe/x7QdvQcjOuAN+Qr/vxGYiP3Tl3Tyt94j4SIAe7JCItYxPrUaYyS8ZeQZ8sxwbN1fwCLlB8JAI7YS+3O6Q7m+oqVATUDpPcXXfzcdJaDk2pOtv1BSHA8x8Dio7j/961dF1RgABL8A2UNlVBUbCTL22vBD4BPaAys758b0S+pP/h34S8K93Ie1A2gHjCqQjZFxA8/S0A+YlNCZIO2BcQPP0tAPmJTQmSDtgXEDz9LQDjUv4F51pBwKL/S3g/x7wD3aPtQNPYPQZ+Kb/W32fqT+KAP5C+AmrY+AHkP2iOYpf/ztxG89GESB6kH0ENgPZepqb8sfGHwAAAP//LdheeAAAAAZJREFUAwCc/OJhq9d/ZgAAAABJRU5ErkJggg==', // 点击返回顶部按钮图片 开头不要添加"@"
	// 点击返回顶部按钮样式
	'back-to-top-style': {
		'border-radius': '50%',
		'background-color': '#59A3FF',
		'padding': '20rpx',
		'width': '36rpx',
		'height': '36rpx',
		'box-shadow': '0 0 6px rgba(0, 0, 0, .3)'
	}
}