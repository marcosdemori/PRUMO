package br.com.megaonline.prumo.update;

import android.app.Activity;
import android.content.Intent;
import android.content.pm.PackageInfo;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.graphics.Typeface;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.provider.Settings;
import android.view.Gravity;
import android.view.View;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;

import androidx.core.content.FileProvider;

import java.io.BufferedInputStream;
import java.io.File;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.security.MessageDigest;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public final class PrumoUpdateActivity extends Activity {
    private static final String TRUSTED_HOST = "updates.megaonline.app.br";
    private static final String TRUSTED_PATH_PREFIX = "/android/prumo-app/";
    private static final int INSTALL_PERMISSION_REQUEST = 4507;

    private final ExecutorService executor = Executors.newSingleThreadExecutor();
    private TextView titleView;
    private TextView statusView;
    private TextView detailView;
    private ProgressBar progressView;
    private Button actionButton;
    private String downloadUrl;
    private String expectedSha256;
    private String expectedVersion;
    private long expectedVersionCode;
    private File downloadedApk;
    private boolean started;
    private boolean waitingInstallPermission;
    private boolean installerLaunched;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        buildUi();
        if (!readAndValidateRequest()) {
            return;
        }
        beginWhenAllowed();
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (waitingInstallPermission && canInstallPackages()) {
            waitingInstallPermission = false;
            actionButton.setVisibility(View.GONE);
            setStatus("Permissão concedida.", "Preparando a atualização…");
            startDownloadOnce();
            return;
        }
        if (installerLaunched) {
            installerLaunched = false;
            actionButton.setText("Tentar instalar novamente");
            actionButton.setOnClickListener(v -> openInstaller());
            actionButton.setVisibility(View.VISIBLE);
            setStatus("Instalação aguardando confirmação", "Se você cancelou a tela do Android, toque abaixo para tentar novamente.");
        }
    }

    @Override
    protected void onDestroy() {
        executor.shutdownNow();
        super.onDestroy();
    }

    private void buildUi() {
        getWindow().setStatusBarColor(Color.rgb(17, 19, 21));
        getWindow().setNavigationBarColor(Color.rgb(17, 19, 21));

        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setGravity(Gravity.CENTER_HORIZONTAL);
        root.setPadding(dp(28), dp(44), dp(28), dp(32));
        root.setBackgroundColor(Color.rgb(17, 19, 21));

        ImageView icon = new ImageView(this);
        icon.setImageResource(getApplicationInfo().icon);
        LinearLayout.LayoutParams iconParams = new LinearLayout.LayoutParams(dp(82), dp(82));
        iconParams.bottomMargin = dp(18);
        root.addView(icon, iconParams);

        titleView = new TextView(this);
        titleView.setText("Atualizando PRUMO");
        titleView.setTextColor(Color.WHITE);
        titleView.setTextSize(27);
        titleView.setTypeface(Typeface.DEFAULT, Typeface.BOLD);
        titleView.setGravity(Gravity.CENTER);
        root.addView(titleView, wrapFullWidth());

        statusView = new TextView(this);
        statusView.setText("Preparando atualização…");
        statusView.setTextColor(Color.WHITE);
        statusView.setTextSize(18);
        statusView.setTypeface(Typeface.DEFAULT, Typeface.BOLD);
        statusView.setGravity(Gravity.CENTER);
        LinearLayout.LayoutParams statusParams = wrapFullWidth();
        statusParams.topMargin = dp(26);
        root.addView(statusView, statusParams);

        detailView = new TextView(this);
        detailView.setTextColor(Color.rgb(180, 185, 188));
        detailView.setTextSize(15);
        detailView.setGravity(Gravity.CENTER);
        detailView.setLineSpacing(0, 1.12f);
        root.addView(detailView, wrapFullWidth());

        progressView = new ProgressBar(this, null, android.R.attr.progressBarStyleHorizontal);
        progressView.setMax(100);
        progressView.setProgress(0);
        progressView.setIndeterminate(true);
        LinearLayout.LayoutParams progressParams = fullWidth(dp(8));
        progressParams.topMargin = dp(28);
        root.addView(progressView, progressParams);

        actionButton = new Button(this);
        actionButton.setText("Continuar");
        actionButton.setTextSize(16);
        actionButton.setAllCaps(false);
        actionButton.setVisibility(View.GONE);
        LinearLayout.LayoutParams actionParams = fullWidth(dp(54));
        actionParams.topMargin = dp(30);
        root.addView(actionButton, actionParams);

        TextView hint = new TextView(this);
        hint.setText("O download é feito pelo próprio PRUMO. O Android apenas confirma a instalação no final.");
        hint.setTextColor(Color.rgb(130, 136, 140));
        hint.setTextSize(13);
        hint.setGravity(Gravity.CENTER);
        LinearLayout.LayoutParams hintParams = wrapFullWidth();
        hintParams.topMargin = dp(28);
        root.addView(hint, hintParams);

        setContentView(root);
    }

    private boolean readAndValidateRequest() {
        Uri data = getIntent() != null ? getIntent().getData() : null;
        if (data == null || !"prumo-update".equalsIgnoreCase(data.getScheme()) || !"install".equalsIgnoreCase(data.getHost())) {
            showError("Atualização inválida", "O PRUMO não recebeu os dados necessários para iniciar a atualização.");
            return false;
        }

        downloadUrl = safe(data.getQueryParameter("url"));
        expectedSha256 = safe(data.getQueryParameter("sha256")).toLowerCase(Locale.ROOT);
        expectedVersion = safe(data.getQueryParameter("version"));
        String code = safe(data.getQueryParameter("version_code"));
        try {
            expectedVersionCode = Long.parseLong(code);
        } catch (NumberFormatException ignored) {
            expectedVersionCode = 0L;
        }

        if (!isTrustedDownloadUrl(downloadUrl)) {
            showError("Atualização bloqueada", "O endereço recebido não pertence ao canal oficial de atualizações do PRUMO.");
            return false;
        }
        if (!expectedSha256.matches("^[a-f0-9]{64}$")) {
            showError("Atualização incompleta", "O pacote não possui a conferência de segurança necessária. Publique novamente a versão pelo PRUMO.");
            return false;
        }
        if (expectedVersion.isEmpty() || expectedVersionCode <= 0) {
            showError("Atualização incompleta", "A versão disponível não pôde ser identificada.");
            return false;
        }

        detailView.setText("Nova versão: " + expectedVersion);
        return true;
    }

    private void beginWhenAllowed() {
        if (!canInstallPackages()) {
            waitingInstallPermission = true;
            progressView.setVisibility(View.GONE);
            setStatus("Autorize as atualizações do PRUMO", "Na primeira atualização interna, o Android precisa permitir que o PRUMO instale a própria atualização. Essa autorização fica salva no aparelho.");
            actionButton.setText("Permitir e continuar");
            actionButton.setOnClickListener(v -> openInstallPermissionSettings());
            actionButton.setVisibility(View.VISIBLE);
            return;
        }
        startDownloadOnce();
    }

    private boolean canInstallPackages() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return true;
        return getPackageManager().canRequestPackageInstalls();
    }

    private void openInstallPermissionSettings() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
            startDownloadOnce();
            return;
        }
        try {
            Intent intent = new Intent(Settings.ACTION_MANAGE_UNKNOWN_APP_SOURCES, Uri.parse("package:" + getPackageName()));
            startActivityForResult(intent, INSTALL_PERMISSION_REQUEST);
        } catch (Exception error) {
            showError("Não foi possível abrir a permissão", "Abra as configurações do Android e permita que o PRUMO instale aplicativos desconhecidos.");
        }
    }

    private void startDownloadOnce() {
        if (started) return;
        started = true;
        progressView.setVisibility(View.VISIBLE);
        progressView.setIndeterminate(true);
        actionButton.setVisibility(View.GONE);
        setStatus("Baixando atualização", "Aguarde. Você pode continuar no PRUMO assim que a instalação terminar.");

        executor.execute(() -> {
            try {
                downloadedApk = downloadAndVerify();
                validateApk(downloadedApk);
                runOnUiThread(() -> {
                    progressView.setIndeterminate(false);
                    progressView.setProgress(100);
                    setStatus("Download concluído", "Pacote conferido com segurança. Abrindo a confirmação do Android…");
                    openInstaller();
                });
            } catch (Exception error) {
                runOnUiThread(() -> showError("Não foi possível atualizar", friendly(error)));
            }
        });
    }

    private File downloadAndVerify() throws Exception {
        File updateDir = new File(getCacheDir(), "updates");
        if (!updateDir.exists() && !updateDir.mkdirs()) throw new Exception("Não foi possível preparar o armazenamento temporário.");
        File partial = new File(updateDir, "PRUMO-" + expectedVersionCode + ".apk.part");
        File target = new File(updateDir, "PRUMO-" + expectedVersionCode + ".apk");
        if (partial.exists()) partial.delete();
        if (target.exists()) target.delete();

        HttpURLConnection connection = (HttpURLConnection) new URL(downloadUrl).openConnection();
        connection.setConnectTimeout(12000);
        connection.setReadTimeout(30000);
        connection.setInstanceFollowRedirects(false);
        connection.setRequestProperty("Accept", "application/vnd.android.package-archive, application/octet-stream");
        connection.setRequestProperty("Cache-Control", "no-cache, no-store");
        connection.connect();

        int status = connection.getResponseCode();
        if (status != HttpURLConnection.HTTP_OK) {
            connection.disconnect();
            throw new Exception("O servidor não entregou o aplicativo (erro " + status + ").");
        }

        long total = Build.VERSION.SDK_INT >= Build.VERSION_CODES.N ? connection.getContentLengthLong() : connection.getContentLength();
        MessageDigest digest = MessageDigest.getInstance("SHA-256");
        long downloaded = 0L;
        int lastPercent = -1;

        try (InputStream input = new BufferedInputStream(connection.getInputStream()); FileOutputStream output = new FileOutputStream(partial)) {
            byte[] buffer = new byte[1024 * 128];
            int read;
            while ((read = input.read(buffer)) != -1) {
                if (Thread.currentThread().isInterrupted()) throw new InterruptedException("Atualização cancelada.");
                output.write(buffer, 0, read);
                digest.update(buffer, 0, read);
                downloaded += read;
                if (total > 0) {
                    int percent = (int) Math.min(99L, (downloaded * 100L) / total);
                    if (percent != lastPercent) {
                        lastPercent = percent;
                        final int value = percent;
                        runOnUiThread(() -> {
                            progressView.setIndeterminate(false);
                            progressView.setProgress(value);
                            detailView.setText("Nova versão: " + expectedVersion + "\nBaixando: " + value + "%");
                        });
                    }
                }
            }
            output.getFD().sync();
        } finally {
            connection.disconnect();
        }

        String actualSha = toHex(digest.digest());
        if (!expectedSha256.equals(actualSha)) {
            partial.delete();
            throw new Exception("A conferência do arquivo falhou. A atualização foi descartada e nada será instalado.");
        }
        if (!partial.renameTo(target)) {
            partial.delete();
            throw new Exception("Não foi possível finalizar o arquivo da atualização.");
        }
        return target;
    }

    private void validateApk(File apk) throws Exception {
        PackageManager pm = getPackageManager();
        int flags = Build.VERSION.SDK_INT >= Build.VERSION_CODES.P ? PackageManager.GET_SIGNING_CERTIFICATES : PackageManager.GET_SIGNATURES;
        PackageInfo archive = pm.getPackageArchiveInfo(apk.getAbsolutePath(), flags);
        if (archive == null) throw new Exception("O arquivo baixado não é um aplicativo Android válido.");
        if (!getPackageName().equals(archive.packageName)) throw new Exception("O pacote baixado não pertence ao PRUMO.");

        long archiveCode = packageVersionCode(archive);
        PackageInfo installed = pm.getPackageInfo(getPackageName(), 0);
        long installedCode = packageVersionCode(installed);
        if (archiveCode != expectedVersionCode) throw new Exception("O pacote baixado não corresponde à versão anunciada.");
        if (archiveCode <= installedCode) throw new Exception("A versão baixada não é mais nova que a instalada.");
    }

    private long packageVersionCode(PackageInfo info) {
        return Build.VERSION.SDK_INT >= Build.VERSION_CODES.P ? info.getLongVersionCode() : info.versionCode;
    }

    private void openInstaller() {
        if (downloadedApk == null || !downloadedApk.isFile()) {
            showError("Atualização indisponível", "O arquivo da atualização não está mais disponível. Tente novamente.");
            return;
        }
        if (!canInstallPackages()) {
            started = false;
            beginWhenAllowed();
            return;
        }
        try {
            Uri uri = FileProvider.getUriForFile(this, getPackageName() + ".prumo-updates", downloadedApk);
            Intent intent = new Intent(Intent.ACTION_VIEW);
            intent.setDataAndType(uri, "application/vnd.android.package-archive");
            intent.addFlags(Intent.FLAG_GRANT_READ_URI_PERMISSION | Intent.FLAG_ACTIVITY_NEW_TASK);
            installerLaunched = true;
            startActivity(intent);
        } catch (Exception error) {
            installerLaunched = false;
            showError("Não foi possível abrir a instalação", "O Android não conseguiu abrir o pacote. Tente novamente.");
        }
    }

    private boolean isTrustedDownloadUrl(String value) {
        try {
            Uri uri = Uri.parse(value);
            String host = uri.getHost();
            String path = uri.getPath();
            return "https".equalsIgnoreCase(uri.getScheme())
                && TRUSTED_HOST.equalsIgnoreCase(host)
                && path != null
                && path.startsWith(TRUSTED_PATH_PREFIX)
                && path.toLowerCase(Locale.ROOT).endsWith(".apk");
        } catch (Exception ignored) {
            return false;
        }
    }

    private void setStatus(String title, String detail) {
        statusView.setText(title);
        detailView.setText(detail);
    }

    private void showError(String title, String detail) {
        progressView.setVisibility(View.GONE);
        setStatus(title, detail);
        actionButton.setText("Fechar");
        actionButton.setOnClickListener(v -> finish());
        actionButton.setVisibility(View.VISIBLE);
    }

    private String friendly(Exception error) {
        String message = error.getMessage();
        if (message == null || message.trim().isEmpty()) return "Confira sua conexão e tente novamente.";
        return message;
    }

    private String safe(String value) {
        return value == null ? "" : value.trim();
    }

    private String toHex(byte[] bytes) {
        StringBuilder builder = new StringBuilder(bytes.length * 2);
        for (byte value : bytes) builder.append(String.format(Locale.ROOT, "%02x", value & 0xff));
        return builder.toString();
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    private LinearLayout.LayoutParams fullWidth(int height) {
        return new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, height);
    }

    private LinearLayout.LayoutParams wrapFullWidth() {
        return new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
    }
}
