const crypto = require('crypto');

function md5(value) {
    return crypto.createHash('md5').update(value).digest('hex');
}

function sha256(value) {
    return crypto.createHash('sha256').update(value).digest('hex');
}

module.exports = { md5, sha256 };
