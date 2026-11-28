<?php

declare(strict_types=1);

namespace app\controller\common;

use app\common\ApiResult;
use app\service\common\FileStorageService;
use support\exception\BusinessException;
use support\Request;
use support\Response;
use Webman\Http\UploadFile;

final class CommonController
{
    public function __construct(
        private readonly FileStorageService $storage = new FileStorageService(),
    ) {
    }

    public function upload(Request $request): Response
    {
        $file = $request->file('file');
        if (!$file instanceof UploadFile) {
            throw new BusinessException('请选择上传文件');
        }
        $result = $this->storage->store($file, date('Y/m/d'));

        return json(ApiResult::successWith([
            'url' => $result['url'],
            'fileName' => $result['url'],
            'newFileName' => $result['name'],
            'originalFilename' => $result['originalName'],
        ]));
    }

    public function uploads(Request $request): Response
    {
        $files = $request->file('files');
        if ($files instanceof UploadFile) {
            $files = [$files];
        }
        if (!is_array($files) || $files === []) {
            throw new BusinessException('请选择上传文件');
        }

        $urls = [];
        $fileNames = [];
        $newFileNames = [];
        $originalNames = [];
        foreach ($files as $file) {
            if (!$file instanceof UploadFile) {
                continue;
            }
            $result = $this->storage->store($file, date('Y/m/d'));
            $urls[] = $result['url'];
            $fileNames[] = $result['url'];
            $newFileNames[] = $result['name'];
            $originalNames[] = $result['originalName'];
        }

        return json(ApiResult::successWith([
            'urls' => implode(',', $urls),
            'fileNames' => implode(',', $fileNames),
            'newFileNames' => implode(',', $newFileNames),
            'originalFilenames' => implode(',', $originalNames),
        ]));
    }

    public function download(Request $request): Response
    {
        $fileName = (string) $request->get('fileName', '');
        if ($fileName === '') {
            throw new BusinessException('文件名称不能为空');
        }
        $path = $this->storage->resolveDownload($fileName);

        return response()->download($path, basename($path));
    }

    public function resource(Request $request): Response
    {
        $resource = (string) $request->get('resource', '');
        if ($resource === '') {
            throw new BusinessException('资源地址不能为空');
        }
        $path = $this->storage->resolveDownload($resource);

        return response()->download($path, basename($path));
    }
}
