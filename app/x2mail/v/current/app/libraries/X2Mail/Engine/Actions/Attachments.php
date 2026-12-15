<?php

namespace X2Mail\Engine\Actions;

use X2Mail\Engine\Enumerations\Capa;
use X2Mail\Engine\Utils;

trait Attachments
{
	/**
	 * Hands uploaded compose attachments back to the browser, base64 encoded.
	 * OpenPGP.js signs and encrypts in the browser, so the attachments have to
	 * be there to end up inside the protected part of the mail.
	 */
	public function DoComposeAttachmentsData() : array
	{
		// all files of one mail together
		$iLimit = 25 * 1024 * 1024;

		$aTempNames = $this->GetActionParam('tempNames', null);
		$oAccount = $this->getAccountFromToken();
		$oFilesProvider = $this->FilesProvider();
		if (!\is_array($aTempNames) || !\count($aTempNames) || !$oAccount || !$oFilesProvider) {
			return $this->FalseResponse();
		}

		$aResult = [];
		$iTotal = 0;
		foreach ($aTempNames as $sTempName) {
			$sTempName = (string) $sTempName;
			$iSize = $oFilesProvider->FileSize($oAccount, $sTempName);
			if (false === $iSize) {
				$this->logWrite('ComposeAttachmentsData: file not found');
				return $this->FalseResponse();
			}
			$iTotal += $iSize;
			if ($iLimit < $iTotal) {
				$this->logWrite('ComposeAttachmentsData: more than 25 MB');
				return $this->FalseResponse();
			}
			$rResource = $oFilesProvider->GetFile($oAccount, $sTempName);
			$sData = \is_resource($rResource) ? \stream_get_contents($rResource) : false;
			if (false === $sData) {
				$this->logWrite('ComposeAttachmentsData: file not readable');
				return $this->FalseResponse();
			}
			$aResult[$sTempName] = \base64_encode($sData);
			unset($sData);
		}

		return $this->DefaultResponse($aResult);
	}

	/**
	 * @throws \X2Mail\Mail\RuntimeException
	 */
	public function DoAttachmentsActions() : array
	{
		$sAction = $this->GetActionParam('target', '');
		$sFolder = $this->GetActionParam('folder', '');
		$sFilename = \X2Mail\Mail\Base\Utils::SecureFileName($this->GetActionParam('filename', ''));
		$aHashes = $this->GetActionParam('hashes', null);
		$oFilesProvider = $this->FilesProvider();
		if (empty($sAction)) {
			$this->logWrite('AttachmentsAction target not set');
		}
		if (!$this->GetCapa(Capa::ATTACHMENTS_ACTIONS->value)) {
			$this->logWrite('AttachmentsAction disabled');
		}
		if (!$oFilesProvider || !$oFilesProvider->IsActive()) {
			$this->logWrite('AttachmentsAction FilesProvider inactive');
		}
		if (empty($sAction) || !$this->GetCapa(Capa::ATTACHMENTS_ACTIONS->value) || !$oFilesProvider || !$oFilesProvider->IsActive()) {
			return $this->FalseResponse();
		}

		$oAccount = $this->initMailClientConnection();

		$bError = false;
		$aData = [];
		$mUIDs = [];

		if (\is_array($aHashes) && \count($aHashes)) {
			foreach ($aHashes as $sZipHash) {
				$aResult = $this->getMimeFileByHash($oAccount, $sZipHash);
				if (empty($aResult['data']) && empty($aResult['fileHash'])) {
					$this->logWrite('AttachmentsAction data/fileHash not set: ' . \print_r($aResult,1));
					$bError = true;
					break;
				}
				$aData[] = $aResult;
				if (!empty($aResult['mimeIndex'])) {
					$mUIDs[$aResult['uid']] = $aResult['uid'];
				}
			}
		}
		$mUIDs = 1 < \count($mUIDs);

		if ($bError || !\count($aData)) {
			return $this->FalseResponse();
		}

		$mResult = false;
		switch (\strtolower($sAction))
		{
			case 'zip':

				$sZipHash = \X2Mail\Mail\Base\Utils::Sha1Rand();
				$sZipFileName = $oFilesProvider->GenerateLocalFullFileName($oAccount, $sZipHash);

				if (!empty($sZipFileName)) {
					if (\class_exists('ZipArchive')) {
						$oZip = new \ZipArchive();
						$oZip->open($sZipFileName, \ZIPARCHIVE::CREATE | \ZIPARCHIVE::OVERWRITE);
						$oZip->setArchiveComment('X2Mail/'.APP_VERSION);
						foreach ($aData as $aItem) {
							$sFileName = ($mUIDs ? "{$aItem['uid']}/" : ($sFolder ? "{$aItem['uid']}-" : '')) . $aItem['fileName'];
							if (isset($aItem['data'])) {
								if (!$oZip->addFromString($sFileName, $aItem['data'])) {
									$bError = true;
								}
							} else {
								$sFullFileNameHash = $oFilesProvider->GetFileName($oAccount, $aItem['fileHash']);
								if (!$oZip->addFile($sFullFileNameHash, $sFileName)) {
									$bError = true;
								}
							}
						}

						if ($bError) {
							$oZip->close();
						} else {
							$bError = !$oZip->close();
						}
/*
					} else {
						@\unlink($sZipFileName);
						$oZip = new \X2Mail\Engine\Stream\ZIP($sZipFileName);
//						$oZip->setArchiveComment('X2Mail/'.APP_VERSION);
						foreach ($aData as $aItem) {
							if ($aItem['fileHash']) {
								$sFullFileNameHash = $oFilesProvider->GetFileName($oAccount, $aItem['fileHash']);
								if (!$oZip->addFile($sFullFileNameHash, $aItem['fileName'])) {
									$bError = true;
								}
							}
						}
						$oZip->close();
*/
					} else {
						@\unlink($sZipFileName);
						$oZip = new \PharData($sZipFileName . '.zip', 0, null, \Phar::ZIP);
						$oZip->compressFiles(\Phar::GZ);
						foreach ($aData as $aItem) {
							$sFileName = ($mUIDs ? "{$aItem['uid']}/" : ($sFolder ? "{$aItem['uid']}-" : '')) . $aItem['fileName'];
							if ($aItem['data']) {
								try {
									$oZip->addFromString($sFileName, \X2Mail\Mail\Base\Utils::UrlSafeBase64Decode($aItem['data']));
								} catch (\Throwable $e) {
									$bError = true;
								}
							} else {
								$oZip->addFile(
									$oFilesProvider->GetFileName($oAccount, $aItem['fileHash']),
									($mUIDs ? "{$aItem['uid']}/" : ($sFolder ? "{$aItem['uid']}-" : '')) . $aItem['fileName']
								);
							}
						}
						$oZip->compressFiles(\Phar::GZ);
						unset($oZip);
						\rename($sZipFileName . '.zip', $sZipFileName);
					}

					if (!$bError) {
						$mResult = array(
							'fileHash' => $this->encodeRawKey(array(
								'fileName' => ($sFilename ?: ($sFolder ? 'messages' : 'attachments')) . \date('-YmdHis') . '.zip',
								'mimeType' => 'application/zip',
								'fileHash' => $sZipHash
							))
						);
					}
				}
				break;

			default:
				$data = new \X2Mail\Engine\AttachmentsAction;
				$data->action = $sAction;
				$data->items = $aData;
				$data->filesProvider = $oFilesProvider;
				$data->account = $oAccount;
				$this->Plugins()->RunHook('json.attachments', array($data));
				$mResult = $data->result;
				break;
		}

		foreach ($aData as $aItem) {
			$aItem['fileHash'] && $oFilesProvider->Clear($oAccount, $aItem['fileHash']);
		}

		return $this->DefaultResponse($bError ? false : $mResult);
	}

	private function getMimeFileByHash(\X2Mail\Engine\Model\Account $oAccount, string $sHash) : array
	{
		$aValues = $this->decodeRawKey($sHash);
		$aValues['fileName'] = empty($aValues['fileName']) ? 'file.dat' : (string) $aValues['fileName'];
		$aValues['fileHash'] = null;
		if (isset($aValues['data'])) {
			$aValues['data'] = \X2Mail\Mail\Base\Utils::UrlSafeBase64Decode($aValues['data']);
		} else if (!empty($aValues['folder']) && !empty($aValues['uid'])) {
			$sFolder = (string) $aValues['folder'];
			$iUid = (int) $aValues['uid'];
			$sMimeIndex = (string) $aValues['mimeIndex'] ?: '';
			$oFileProvider = $this->FilesProvider();
			$this->MailClient()->MessageMimeStream(
				function ($rResource, $sContentType, $sFileName, $sMimeIndex = '')
				use ($oAccount, $oFileProvider, &$aValues) {
					unset($sContentType, $sFileName, $sMimeIndex);
					if (\is_resource($rResource)) {
						$sContentTypeIn = isset($aValues['mimeType']) ? (string) $aValues['mimeType'] : '';
						$sHash = \X2Mail\Mail\Base\Utils::Sha1Rand($aValues['fileName'].'~'.$sContentTypeIn);
						$rTempResource = $oFileProvider->GetFile($oAccount, $sHash, 'wb+');
						if (\is_resource($rTempResource)) {
							if (-1 < \X2Mail\Mail\Base\Utils::WriteStream($rResource, $rTempResource)) {
								$sResultHash = $sHash;
								$aValues['fileHash'] = $sHash;
							}
							\fclose($rTempResource);
						}
					}
				},
				$sFolder,
				$iUid,
				$sMimeIndex
			);
		}

		return $aValues;
	}
}
