import java.util.HashMap;
import java.util.Map;

public class ClientSDK {
    private static final String DEFAULT_HOST = "http://localhost:8000/sdk/api/";
    private static final String TAG = "ClientSDK";
    
    private String projectId;
    private String rc4Key;
    
    public ClientSDK(String projectId, String rc4Key) {
        this.projectId = projectId;
        this.rc4Key = rc4Key;
    }
    
    /**
     * 卡密登录
     * @param card 卡密
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result cardLogin(String card, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "cardLogin";
        Map<String, String> data = new HashMap<>();
        data.put("card", card);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + card);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送cardLogin请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 卡密登出
     * @param card 卡密
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result cardLogout(String card, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "cardLogout";
        Map<String, String> data = new HashMap<>();
        data.put("card", card);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + card);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送cardLogout请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 卡密心跳检测
     * @param card 卡密
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result cardHeartbeat(String card, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "cardHeartbeat";
        Map<String, String> data = new HashMap<>();
        data.put("card", card);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + card);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送cardHeartbeat请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户登录
     * @param username 用户名
     * @param password 密码
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result userLogin(String username, String password, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "userLogin";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("password", password);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + username + password);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userLogin请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户注册
     * @param username 用户名
     * @param password 密码
     * @param deviceId 设备ID（MAC地址）
     * @param extraData 额外数据（昵称、性别、手机号等）
     * @return Result
     */
    public Result userRegister(String username, String password, String deviceId, Map<String, String> extraData) {
        String method = "POST";
        String path = DEFAULT_HOST + "userRegister";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("password", password);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        
        // 合并额外数据
        if (extraData != null) {
            data.putAll(extraData);
        }
        
        String sign = getMd5(projectId + rc4Key + username + password);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userRegister请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户登出
     * @param username 用户名
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result userLogout(String username, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "userLogout";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + username);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userLogout请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户心跳检测
     * @param username 用户名
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result userHeartbeat(String username, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "userHeartbeat";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + username);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userHeartbeat请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 获取用户信息
     * @param username 用户名
     * @param token 用户token
     * @return Result
     */
    public Result getUserInfo(String username, String token) {
        String method = "POST";
        String path = DEFAULT_HOST + "userInfo";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("token", token);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + username + token);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userInfo请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户签到
     * @param username 用户名
     * @param token 用户token
     * @return Result
     */
    public Result userClockin(String username, String token) {
        String method = "POST";
        String path = DEFAULT_HOST + "userClockin";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("token", token);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + username + token);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userClockin请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 修改用户密码
     * @param username 用户名
     * @param token 用户token
     * @param newPassword 新密码
     * @return Result
     */
    public Result changePassword(String username, String token, String newPassword) {
        String method = "POST";
        String path = DEFAULT_HOST + "userPass";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("token", token);
        data.put("password", newPassword);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + username + token + newPassword);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userPass请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户QQ登录
     * @param openid QQ openid
     * @param accessToken QQ access_token
     * @param deviceId 设备ID（MAC地址）
     * @return Result
     */
    public Result userQQLogin(String openid, String accessToken, String deviceId) {
        String method = "POST";
        String path = DEFAULT_HOST + "userQQLogin";
        Map<String, String> data = new HashMap<>();
        data.put("openid", openid);
        data.put("access_token", accessToken);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        data.put("mac", deviceId);
        String sign = getMd5(projectId + rc4Key + openid + accessToken);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userQQLogin请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户QQ绑定
     * @param username 用户名
     * @param token 用户token
     * @param openid QQ openid
     * @param accessToken QQ access_token
     * @return Result
     */
    public Result userQQBind(String username, String token, String openid, String accessToken) {
        String method = "POST";
        String path = DEFAULT_HOST + "userQQBind";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("token", token);
        data.put("openid", openid);
        data.put("access_token", accessToken);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + username + token + openid + accessToken);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userQQBind请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户手机号登录
     * @param phone 手机号
     * @param password 密码
     * @return Result
     */
    public Result userPhoneLogin(String phone, String password) {
        String method = "POST";
        String path = DEFAULT_HOST + "userPhoneLogin";
        Map<String, String> data = new HashMap<>();
        data.put("phone", phone);
        data.put("password", password);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + phone + password);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userPhoneLogin请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户手机号绑定
     * @param phone 手机号
     * @param userToken 用户token
     * @return Result
     */
    public Result userPhoneBind(String phone, String userToken) {
        String method = "POST";
        String path = DEFAULT_HOST + "userPhoneBind";
        Map<String, String> data = new HashMap<>();
        data.put("phone", phone);
        data.put("user_token", userToken);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + phone + userToken);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userPhoneBind请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户手机号解绑
     * @param phone 手机号
     * @param userToken 用户token
     * @return Result
     */
    public Result userPhoneUnbind(String phone, String userToken) {
        String method = "POST";
        String path = DEFAULT_HOST + "userPhoneUnbind";
        Map<String, String> data = new HashMap<>();
        data.put("phone", phone);
        data.put("user_token", userToken);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + phone + userToken);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userPhoneUnbind请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 设置用户名
     * @param token 用户token
     * @param username 用户名
     * @return Result
     */
    public Result userSetName(String token, String username) {
        String method = "POST";
        String path = DEFAULT_HOST + "userSetName";
        Map<String, String> data = new HashMap<>();
        data.put("token", token);
        data.put("username", username);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + token + username);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userSetName请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户邮箱登录
     * @param email 邮箱
     * @param password 密码
     * @return Result
     */
    public Result userEmailLogin(String email, String password) {
        String method = "POST";
        String path = DEFAULT_HOST + "userEmailLogin";
        Map<String, String> data = new HashMap<>();
        data.put("email", email);
        data.put("password", password);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + email + password);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userEmailLogin请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户邮箱绑定
     * @param email 邮箱
     * @param userToken 用户token
     * @return Result
     */
    public Result userEmailBind(String email, String userToken) {
        String method = "POST";
        String path = DEFAULT_HOST + "userEmailBind";
        Map<String, String> data = new HashMap<>();
        data.put("email", email);
        data.put("user_token", userToken);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + email + userToken);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userEmailBind请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户邮箱解绑
     * @param email 邮箱
     * @param userToken 用户token
     * @return Result
     */
    public Result userEmailUnbind(String email, String userToken) {
        String method = "POST";
        String path = DEFAULT_HOST + "userEmailUnbind";
        Map<String, String> data = new HashMap<>();
        data.put("email", email);
        data.put("user_token", userToken);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + email + userToken);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userEmailUnbind请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 获取公告
     * @param projectId 项目ID（可选）
     * @return Result
     */
    public Result getNotice(String projectId) {
        String method = "POST";
        String path = DEFAULT_HOST + "getNotice";
        Map<String, String> data = new HashMap<>();
        data.put("project_id", projectId != null ? projectId : this.projectId);
        data.put("key", rc4Key);
        String sign = getMd5(this.projectId + rc4Key + (projectId != null ? projectId : this.projectId));
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送getNotice请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 获取验证码
     * @param type 验证码类型（0注册，1登录，2修改密码，3自定义）
     * @param receive 接收方（手机号或邮箱）
     * @return Result
     */
    public Result getCode(String type, String receive) {
        String method = "POST";
        String path = DEFAULT_HOST + "getCode";
        Map<String, String> data = new HashMap<>();
        data.put("type", type);
        data.put("receive", receive);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + type + receive);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送getCode请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 用户充值
     * @param username 用户名
     * @param token 用户token
     * @param card 充值卡密
     * @return Result
     */
    public Result userRecharge(String username, String token, String card) {
        String method = "POST";
        String path = DEFAULT_HOST + "userRecharge";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("token", token);
        data.put("card", card);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + username + token + card);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userRecharge请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 修改用户头像
     * @param username 用户名
     * @param token 用户token
     * @param pic 头像链接
     * @return Result
     */
    public Result userPic(String username, String token, String pic) {
        String method = "POST";
        String path = DEFAULT_HOST + "userPic";
        Map<String, String> data = new HashMap<>();
        data.put("username", username);
        data.put("token", token);
        data.put("pic", pic);
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        String sign = getMd5(projectId + rc4Key + username + token + pic);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送userPic请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 测试接口
     * @param extraData 额外测试数据
     * @return Result
     */
    public Result test(Map<String, String> extraData) {
        String method = "POST";
        String path = DEFAULT_HOST + "test";
        Map<String, String> data = new HashMap<>();
        data.put("project_id", projectId);
        data.put("key", rc4Key);
        
        // 合并额外数据
        if (extraData != null) {
            data.putAll(extraData);
        }
        
        String sign = getMd5(projectId + rc4Key);
        data.put("sign", sign);
        System.out.println(TAG + ": 准备发送test请求到: " + path);
        return this.request(path, method, data, null);
    }
    
    /**
     * 执行请求（根据您的要求，这里只是模拟）
     * @param path 请求路径
     * @param method 请求方法
     * @param data 请求数据
     * @param headers 请求头
     * @return Result
     */
    private Result request(String path, String method, Map<String, String> data, Map<String, String> headers) {
        // 根据您的说明，这里不需要实际的HTTP请求实现
        // 只是按照模板提供完整的方法
        return new Result();
    }
    
    /**
     * MD5加密
     * @param str 待加密字符串
     * @return 加密后的字符串
     */
    private String getMd5(String str) {
        // 这里应该是MD5加密实现
        // 为了简化，我们返回一个模拟值
        return "md5_" + str;
    }
    
    /**
     * 结果类
     */
    public static class Result {
        // 根据实际需求实现
    }
}