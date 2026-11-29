import { useState } from 'react';

type Props = {
    deactivationUrl: string | null;
};

export default function ProfileManagementCard({
    deactivationUrl,
}: Props) {
    const [confirming, setConfirming] = useState(false);

    return (
        <section className="accountCard profileManagementCard">
            <h2>Profile Management</h2>

            <p>
                You can deactivate your Perfect10 profile without deleting
                your account or losing your existing game history.
            </p>

            {!confirming ? (
                <div className="profileManagementActions">
                    <button
                        type="button"
                        className="profileDeactivateButton"
                        disabled={!deactivationUrl}
                        onClick={() => setConfirming(true)}
                    >
                        Deactivate Profile
                    </button>

                    {!deactivationUrl && (
                        <p className="accountMessage" role="status">
                            Profile deactivation is currently unavailable.
                        </p>
                    )}
                </div>
            ) : (
                <div
                    className="profileDeactivationConfirmation"
                    role="group"
                    aria-labelledby="profileDeactivationTitle"
                >
                    <h3 id="profileDeactivationTitle">
                        Are you sure you want to deactivate your profile?
                    </h3>

                    <p>
                        You will lose access to Perfect10 until you
                        reactivate your profile through Elsewhere.
                    </p>

                    <p>
                        Your predictions, scores and historical records
                        will be preserved. Your Elsewhere account will
                        remain active.
                    </p>

                    <div className="profileManagementActions">
                        <a
                            href={deactivationUrl ?? undefined}
                            className="profileDeactivateButton profileDeactivateConfirm"
                        >
                            Confirm Deactivation
                        </a>

                        <button
                            type="button"
                            className="profileDeactivateCancel"
                            onClick={() => setConfirming(false)}
                        >
                            Cancel
                        </button>
                    </div>
                </div>
            )}
        </section>
    );
}
