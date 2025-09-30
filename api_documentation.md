# API接口文档

## 基本信息
- **基础URL**: `/api/index/index`
- **请求方式**: GET/POST
- **统一参数**: `code` (指定具体接口功能)

## 通用响应格式
```json
{
  "code": 200,
  "msg": "操作成功",
  "data": {},
  "config": {}
}
```

## 错误码说明
| 错误码 | 说明 |
|--------|------|
| 200 | 操作成功 |
| 400 | 参数错误/操作失败 |
| -200 | 缺少必要参数 |
| 500 | 服务器内部错误 |

## 接口列表

### 1. 测试接口
- **接口路径**: `/api/index/index?code=test`
- **请求方式**: GET/POST
- **功能说明**: 测试接口连通性
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: test |
  | * | * | 否 | 任意参数 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "测试成功",
  "data": {},
  "config": {}
}
```

### 2. 获取公告
- **接口路径**: `/api/index/index?code=notice`
- **请求方式**: GET/POST
- **功能说明**: 获取系统公告信息
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: notice |
  | id | string | 否 | 公告ID |
  | project_id | string | 否 | 项目ID |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "公告获取成功",
  "data": [
    {
      "id": "1",
      "title": "公告标题",
      "content": "公告内容"
    }
  ],
  "config": {}
}
```

### 3. 卡密登录
- **接口路径**: `/api/index/index?code=cardLogin`
- **请求方式**: GET/POST
- **功能说明**: 使用卡密进行登录认证
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: cardLogin |
  | card | string | 是 | 卡密号码 |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "登录成功",
  "data": {
    "card": "CARD123456",
    "end_time": 1672502400,
    "mac_token": "随机token"
  },
  "config": {}
}
```

### 4. 卡密登出
- **接口路径**: `/api/index/index?code=cardLogout`
- **请求方式**: GET/POST
- **功能说明**: 卡密用户登出
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: cardLogout |
  | card | string | 是 | 卡密号码 |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "退出成功",
  "data": [],
  "config": {}
}
```

### 5. 卡密心跳
- **接口路径**: `/api/index/index?code=cardHeartbeat`
- **请求方式**: GET/POST
- **功能说明**: 卡密用户心跳检测，保持在线状态
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: cardHeartbeat |
  | card | string | 是 | 卡密号码 |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "心跳成功",
  "data": [],
  "config": {}
}
```

### 6. 用户登录
- **接口路径**: `/api/index/index?code=userLogin`
- **请求方式**: GET/POST
- **功能说明**: 用户名密码登录
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: userLogin |
  | username | string | 是 | 用户名 |
  | password | string | 是 | 密码 |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "登录成功",
  "data": {
    "username": "testuser",
    "vip_time": 1672502400,
    "nickname": "测试用户",
    "token": "用户token",
    "mac_token": "设备token"
  },
  "config": {}
}
```

### 7. 用户注册
- **接口路径**: `/api/index/index?code=userRegister`
- **请求方式**: GET/POST
- **功能说明**: 新用户注册
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: userRegister |
  | username | string | 是 | 用户名 |
  | password | string | 是 | 密码 |
  | nickname | string | 否 | 昵称 |
  | sex | string | 否 | 性别 |
  | phone | string | 否 | 手机号 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "注册成功",
  "data": [],
  "config": {}
}
```

### 8. 用户登出
- **接口路径**: `/api/index/index?code=userLogout`
- **请求方式**: GET/POST
- **功能说明**: 用户登出
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: userLogout |
  | username | string | 是 | 用户名 |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "注销成功",
  "data": [],
  "config": {}
}
```

### 9. 用户心跳
- **接口路径**: `/api/index/index?code=user_heartbeat`
- **请求方式**: GET/POST
- **功能说明**: 用户心跳检测，保持在线状态
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_heartbeat |
  | username | string | 是 | 用户名 |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "心跳成功",
  "data": [],
  "config": {}
}
```

### 10. 用户信息
- **接口路径**: `/api/index/index?code=userInfo`
- **请求方式**: GET/POST
- **功能说明**: 获取用户详细信息
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: userInfo |
  | username | string | 是 | 用户名 |
  | token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "查询成功",
  "data": {
    "id": "1",
    "username": "testuser",
    "nickname": "测试用户",
    "vip_time": 1672502400
  },
  "config": {}
}
```

### 11. 用户密码修改
- **接口路径**: `/api/index/index?code=user_pass`
- **请求方式**: GET/POST
- **功能说明**: 修改用户密码
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_pass |
  | username | string | 是 | 用户名 |
  | token | string | 是 | 用户token |
  | password | string | 是 | 新密码 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "修改成功",
  "data": [],
  "config": {}
}
```

### 12. 用户签到
- **接口路径**: `/api/index/index?code=user_clockin`
- **请求方式**: GET/POST
- **功能说明**: 用户每日签到
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_clockin |
  | username | string | 是 | 用户名 |
  | token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "签到成功",
  "data": [],
  "config": {}
}
```

### 13. QQ登录
- **接口路径**: `/api/index/index?code=user_qq_login`
- **请求方式**: GET/POST
- **功能说明**: 使用QQ授权登录
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_qq_login |
  | openid | string | 是 | QQ openid |
  | access_token | string | 是 | QQ access_token |
  | mac | string | 是 | 设备MAC地址 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "QQ登录成功",
  "data": {
    "token": "用户token"
  },
  "config": {}
}
```

### 14. QQ绑定
- **接口路径**: `/api/index/index?code=user_qq_bind`
- **请求方式**: GET/POST
- **功能说明**: 绑定QQ账号到现有用户
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_qq_bind |
  | openid | string | 是 | QQ openid |
  | access_token | string | 是 | QQ access_token |
  | username | string | 是 | 用户名 |
  | token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "QQ绑定成功",
  "data": [],
  "config": {}
}
```

### 15. 手机号登录
- **接口路径**: `/api/index/index?code=user_phone_login`
- **请求方式**: GET/POST
- **功能说明**: 使用手机号和密码登录
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_phone_login |
  | phone | string | 是 | 手机号 |
  | password | string | 是 | 密码 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "登录成功",
  "data": {
    "token": "用户token"
  },
  "config": {}
}
```

### 16. 手机号绑定
- **接口路径**: `/api/index/index?code=user_phone_bind`
- **请求方式**: GET/POST
- **功能说明**: 绑定手机号到用户账户
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_phone_bind |
  | phone | string | 是 | 手机号 |
  | user_token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "绑定成功",
  "data": [],
  "config": {}
}
```

### 17. 手机号解绑
- **接口路径**: `/api/index/index?code=user_phone_unbind`
- **请求方式**: GET/POST
- **功能说明**: 解除手机号绑定
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_phone_unbind |
  | phone | string | 是 | 手机号 |
  | user_token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "解绑成功",
  "data": [],
  "config": {}
}
```

### 18. 用户名设置
- **接口路径**: `/api/index/index?code=user_name`
- **请求方式**: GET/POST
- **功能说明**: 为未设置用户名的用户设置用户名
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_name |
  | token | string | 是 | 用户token |
  | username | string | 是 | 要设置的用户名 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "设置成功",
  "data": [],
  "config": {}
}
```

### 19. 邮箱登录
- **接口路径**: `/api/index/index?code=user_email_login`
- **请求方式**: GET/POST
- **功能说明**: 使用邮箱和密码登录
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_email_login |
  | email | string | 是 | 邮箱地址 |
  | password | string | 是 | 密码 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "登录成功",
  "data": {
    "token": "用户token"
  },
  "config": {}
}
```

### 20. 邮箱绑定
- **接口路径**: `/api/index/index?code=user_email_bind`
- **请求方式**: GET/POST
- **功能说明**: 绑定邮箱到用户账户
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_email_bind |
  | email | string | 是 | 邮箱地址 |
  | user_token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "绑定成功",
  "data": [],
  "config": {}
}
```

### 21. 邮箱解绑
- **接口路径**: `/api/index/index?code=user_email_unbind`
- **请求方式**: GET/POST
- **功能说明**: 解除邮箱绑定
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: user_email_unbind |
  | email | string | 是 | 邮箱地址 |
  | user_token | string | 是 | 用户token |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "解绑成功",
  "data": [],
  "config": {}
}
```

### 22. 获取验证码
- **接口路径**: `/api/index/index?code=getCode`
- **请求方式**: GET/POST
- **功能说明**: 获取各类验证码（注册、登录、修改密码等）
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: getCode |
  | type | string | 是 | 验证码类型（0注册，1登录，2修改密码，3自定义） |
  | receive | string | 是 | 接收方（手机号或邮箱） |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "发送成功",
  "data": {
    "code": "123456"
  },
  "config": {}
}
```

### 23. 用户充值
- **接口路径**: `/api/index/index?code=userRecharge`
- **请求方式**: GET/POST
- **功能说明**: 使用卡密为用户充值VIP时间
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: userRecharge |
  | username | string | 是 | 用户名 |
  | token | string | 是 | 用户token |
  | card | string | 是 | 充值卡密 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "充值成功",
  "data": [],
  "config": {}
}
```

### 24. 用户头像修改
- **接口路径**: `/api/index/index?code=userPic`
- **请求方式**: GET/POST
- **功能说明**: 修改用户头像
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: userPic |
  | username | string | 是 | 用户名 |
  | token | string | 是 | 用户token |
  | pic | string | 是 | 头像图片链接 |
- **响应示例**:
```json
{
  "code": 200,
  "msg": "修改成功",
  "data": [],
  "config": {}
}
```

### 25. 兼容接口
- **接口路径**: `/api/index/index?code=compatible`
- **请求方式**: GET/POST
- **功能说明**: 兼容旧版本接口调用
- **请求参数**:
  | 参数名 | 类型 | 必填 | 说明 |
  |--------|------|------|------|
  | code | string | 是 | 固定值: compatible |
  | api | string | 是 | 兼容的API标识 |
  | * | * | 否 | 根据具体兼容API而定 |

## 兼容API映射关系
- `api=kmlogon` 或 `api=cardLogin` → 对应卡密登录接口
- `api=notice` → 对应公告获取接口
- `api=kmunmachine` → 对应卡密登出接口